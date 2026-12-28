<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfitLossReportTest extends TestCase
{
    use RefreshDatabase;

    private function signInAs(string $role): void
    {
        Sanctum::actingAs(User::create([
            'name' => $role,
            'email' => strtolower($role).'@example.com',
            'password' => 'password123',
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
        ]));
    }

    private function product(string $sku, float $cost, float $price): Product
    {
        return Product::create([
            'name' => "Product {$sku}",
            'sku' => $sku,
            'purchase_price' => $cost,
            'selling_price' => $price,
            'quantity' => 100,
            'minimum_stock_level' => 0,
        ]);
    }

    /** Sell through the real endpoint at a given UTC time. */
    private function sell(string $utcTime, array $quantities): void
    {
        $this->travelTo($utcTime);
        $this->postJson('/api/sales', ['items' => array_map(
            fn ($id, $quantity) => ['product_id' => $id, 'quantity' => $quantity],
            array_keys($quantities),
            $quantities,
        )])->assertCreated();
    }

    private function report(string $from, string $to, string $timezone = 'UTC')
    {
        return $this->getJson('/api/reports/profit-loss?'.http_build_query(compact('from', 'to', 'timezone')))->assertOk();
    }

    public function test_totals_items_and_days_include_profit_and_loss(): void
    {
        $this->signInAs('Admin');
        $winner = $this->product('WIN', 6.10, 10.30);
        $loser = $this->product('LOSE', 20, 15);

        $this->sell('2026-05-01 10:00:00', [$winner->id => 3]);
        $this->sell('2026-05-02 10:00:00', [$winner->id => 1, $loser->id => 2]);

        $response = $this->report('2026-05-01', '2026-05-02');

        $response->assertJsonPath('summary.sales_count', 2)
            ->assertJsonPath('summary.units_sold', 6)
            ->assertJsonPath('summary.revenue', 71.2)
            ->assertJsonPath('summary.cost', 64.4)
            ->assertJsonPath('summary.profit', 6.8)
            ->assertJsonPath('items.0.sku', 'WIN')
            ->assertJsonPath('items.0.units_sold', 4)
            ->assertJsonPath('items.0.profit', 16.8)
            ->assertJsonPath('items.1.profit', -10)
            ->assertJsonPath('days.0.date', '2026-05-02')
            ->assertJsonPath('days.0.profit', -5.8)
            ->assertJsonPath('days.1.date', '2026-05-01')
            ->assertJsonPath('days.1.items.0.units_sold', 3);
    }

    public function test_later_price_changes_and_deletion_do_not_change_past_profit(): void
    {
        $this->signInAs('Admin');
        $product = $this->product('OLD', 4, 10);
        $this->sell('2026-05-01 10:00:00', [$product->id => 1]);

        $product->update(['purchase_price' => 9, 'name' => 'Renamed']);
        $product->delete();

        $this->report('2026-05-01', '2026-05-01')
            ->assertJsonPath('summary.profit', 6)
            ->assertJsonPath('items.0.name', 'Product OLD');
    }

    public function test_day_boundaries_follow_the_users_timezone(): void
    {
        $this->signInAs('Admin');
        $product = $this->product('TZ', 1, 2);
        // 22:30 UTC on 1 May is 01:30 on 2 May in Nairobi (UTC+3).
        $this->sell('2026-05-01 22:30:00', [$product->id => 1]);

        $this->report('2026-05-01', '2026-05-01', 'Africa/Nairobi')->assertJsonPath('summary.sales_count', 0);
        $this->report('2026-05-02', '2026-05-02', 'Africa/Nairobi')
            ->assertJsonPath('summary.sales_count', 1)
            ->assertJsonPath('days.0.date', '2026-05-02');
        $this->report('2026-05-01', '2026-05-01')->assertJsonPath('summary.sales_count', 1);
    }

    public function test_lines_without_a_recorded_cost_are_left_out_of_profit(): void
    {
        $sale = Sale::create(['total_amount' => 10, 'status' => 'completed']);
        $sale->items()->create(['quantity' => 2, 'unit_price' => 5, 'subtotal' => 10]);
        $this->signInAs('Admin');

        $today = now()->toDateString();
        $this->report($today, $today)
            ->assertJsonPath('summary.revenue', 10)
            ->assertJsonPath('summary.profit', null)
            ->assertJsonPath('summary.units_without_cost', 2);
    }

    public function test_empty_period_validation_and_access(): void
    {
        $this->signInAs('Staff');
        $this->report('2026-01-01', '2026-12-31')
            ->assertJsonPath('summary.profit', 0)
            ->assertJsonPath('items', []);

        $this->getJson('/api/reports/profit-loss?from=2026-05-02&to=2026-05-01')->assertJsonValidationErrors('to');
        $this->getJson('/api/reports/profit-loss?from=yesterday&to=2026-05-01')->assertJsonValidationErrors('from');

        $this->signInAs('Cashier');
        $this->getJson('/api/reports/profit-loss?from=2026-05-01&to=2026-05-01')->assertForbidden();
    }
}
