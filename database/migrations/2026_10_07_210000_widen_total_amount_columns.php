<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen total_amount in shop_orders and unit_price in shop_order_items
     * to decimal(15,2) to accommodate large UGX amounts (e.g. 560,000,000).
     * decimal(10,2) only supports up to ~99,999,999.99.
     */
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->decimal('total_amount', 15, 2)->change();
        });

        Schema::table('shop_order_items', function (Blueprint $table) {
            $table->decimal('unit_price', 15, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->decimal('total_amount', 10, 2)->change();
        });

        Schema::table('shop_order_items', function (Blueprint $table) {
            $table->decimal('unit_price', 10, 2)->change();
        });
    }
};
