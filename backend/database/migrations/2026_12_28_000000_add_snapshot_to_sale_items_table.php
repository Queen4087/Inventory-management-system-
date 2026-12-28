<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep what was true at the time of sale, so later product edits or
     * deletions do not change past profit reports.
     */
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->string('product_name')->nullable();
            $table->string('product_sku')->nullable();
            $table->decimal('unit_cost', 10, 2)->nullable();
        });

        // Existing sales never recorded a cost. The current purchase price is the best estimate.
        DB::statement('
            UPDATE sale_items SET
                product_name = (SELECT name FROM products WHERE products.id = sale_items.product_id),
                product_sku = (SELECT sku FROM products WHERE products.id = sale_items.product_id),
                unit_cost = (SELECT purchase_price FROM products WHERE products.id = sale_items.product_id)
            WHERE product_id IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'product_sku', 'unit_cost']);
        });
    }
};
