<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function dashboardStats()
    {
        $totalProducts = Product::count();
        $lowStockItems = Product::whereColumn('quantity', '<=', 'minimum_stock_level')->count();
        
        $totalRevenue = Sale::sum('total_amount');
        $totalSalesCount = Sale::count();
        $inventoryValue = Product::selectRaw('SUM(quantity * purchase_price) as value')->value('value') ?? 0;

        return response()->json([
            'total_products' => $totalProducts,
            'low_stock_items' => $lowStockItems,
            'total_revenue' => (float)$totalRevenue,
            'total_sales' => $totalSalesCount,
            'inventory_value' => (float)$inventoryValue,
        ]);
    }

    public function dailySales(Request $request)
    {
        $days = $request->query('days', 7);
        $startDate = Carbon::today()->subDays($days - 1);

        $date = $this->formatCreatedAt('%Y-%m-%d');

        $sales = Sale::where('created_at', '>=', $startDate)
            ->selectRaw("{$date} as date, SUM(total_amount) as total, COUNT(id) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->each(fn ($row) => $row->total = (float) $row->total);

        return response()->json($sales);
    }

    public function monthlyRevenue()
    {
        $year = $this->formatCreatedAt('%Y');
        $month = $this->formatCreatedAt('%m');

        $results = Sale::selectRaw("{$year} as year, {$month} as month, SUM(total_amount) as total")
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get()
            ->reverse()
            ->values()
            // MySQL returns SUM() of a decimal as a string, SQLite as a number.
            ->each(fn ($row) => $row->total = (float) $row->total);

        return response()->json($results);
    }

    public function inventoryByCategory()
    {
        $results = \App\Models\Category::with(['products' => function($query) {
                $query->select('category_id', 'quantity', 'purchase_price');
            }])
            ->get()
            ->map(function ($category) {
                $value = $category->products->sum(function ($product) {
                    return $product->quantity * $product->purchase_price;
                });
                return [
                    'name' => $category->name,
                    'value' => (float)$value
                ];
            })
            ->filter(fn($item) => $item['value'] > 0)
            ->values();

        return response()->json($results);
    }

    public function topProducts(Request $request)
    {
        $limit = $request->query('limit', 5);
        $type = $request->query('type', 'revenue'); // revenue or quantity

        if ($type === 'revenue') {
            $products = \App\Models\SaleItem::selectRaw('product_id, SUM(quantity * unit_price) as total_revenue, SUM(quantity) as total_sold')
                ->with('product:id,name,sku')
                ->groupBy('product_id')
                ->orderBy('total_revenue', 'desc')
                ->limit($limit)
                ->get();
        } else {
            $products = \App\Models\SaleItem::selectRaw('product_id, SUM(quantity) as total_sold, SUM(quantity * unit_price) as total_revenue')
                ->with('product:id,name,sku')
                ->groupBy('product_id')
                ->orderBy('total_sold', 'desc')
                ->limit($limit)
                ->get();
        }

        return response()->json($products);
    }

    public function lowStockAlerts()
    {
        $products = Product::whereColumn('quantity', '<=', 'minimum_stock_level')
            ->select('id', 'name', 'sku', 'quantity', 'minimum_stock_level')
            ->limit(10)
            ->get();

        return response()->json($products);
    }

    /**
     * Profit or loss for a date range: total, per product, and per day.
     * Profit is sales revenue minus the purchase cost of the items sold.
     */
    public function profitLoss(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'timezone' => 'nullable|timezone:all_with_bc',
        ]);

        // Days are the user's calendar days, while timestamps are stored in the app timezone.
        $appTimezone = config('app.timezone');
        $timezone = $validated['timezone'] ?? $appTimezone;
        $start = Carbon::parse($validated['from'], $timezone)->startOfDay()->setTimezone($appTimezone);
        $end = Carbon::parse($validated['to'], $timezone)->addDay()->startOfDay()->setTimezone($appTimezone);

        $sales = Sale::with('items')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->orderBy('created_at')
            ->get();

        $lines = $sales->flatMap(fn (Sale $sale) => $sale->items->map(fn ($item) => [
            'date' => $sale->created_at->copy()->setTimezone($timezone)->toDateString(),
            // Deleted products have no id any more, so fall back to the recorded SKU.
            'key' => $item->product_id ? 'id:'.$item->product_id : 'sku:'.$item->product_sku,
            'name' => $item->product_name ?? 'Deleted product',
            'sku' => $item->product_sku,
            'quantity' => (int) $item->quantity,
            // Money is added up in cents to avoid floating point drift.
            'revenue' => (int) round($item->subtotal * 100),
            'cost' => $item->unit_cost === null ? null : (int) round($item->unit_cost * 100) * $item->quantity,
        ]));

        $days = $lines->groupBy('date')->sortKeysDesc()->map(fn ($dayLines, $date) => [
            'date' => $date,
            ...$this->totals($dayLines),
            'items' => $this->byProduct($dayLines),
        ])->values();

        return response()->json([
            'summary' => ['sales_count' => $sales->count(), ...$this->totals($lines)],
            'items' => $this->byProduct($lines),
            'days' => $days,
        ]);
    }

    private function byProduct($lines)
    {
        return $lines->groupBy('key')->map(fn ($group, $key) => [
            'key' => $key,
            'name' => $group->last()['name'],
            'sku' => $group->last()['sku'],
            ...$this->totals($group),
        ])->sortByDesc('revenue')->values();
    }

    private function totals($lines): array
    {
        // Lines without a recorded cost count towards revenue but not towards profit.
        $costed = $lines->whereNotNull('cost');
        $hasCost = $costed->isNotEmpty() || $lines->isEmpty();

        return [
            'units_sold' => $lines->sum('quantity'),
            'units_without_cost' => $lines->whereNull('cost')->sum('quantity'),
            'revenue' => $lines->sum('revenue') / 100,
            'cost' => $hasCost ? $costed->sum('cost') / 100 : null,
            'profit' => $hasCost ? ($costed->sum('revenue') - $costed->sum('cost')) / 100 : null,
        ];
    }

    /**
     * SQL that formats created_at. SQLite and MySQL name this function differently.
     */
    private function formatCreatedAt(string $format): string
    {
        return Sale::query()->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('{$format}', created_at)"
            : "DATE_FORMAT(created_at, '{$format}')";
    }
}
