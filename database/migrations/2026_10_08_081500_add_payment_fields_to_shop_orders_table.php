<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('shop_orders', 'payment_reference')) {
                $table->string('payment_reference')->nullable()->index()->after('paystack_reference');
            }
            if (!Schema::hasColumn('shop_orders', 'payment_provider')) {
                $table->string('payment_provider')->nullable()->after('payment_reference');
            }
            if (!Schema::hasColumn('shop_orders', 'phone')) {
                $table->string('phone')->nullable()->after('payment_provider');
            }
            if (!Schema::hasColumn('shop_orders', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('shop_orders', 'customer_name')) {
                $table->string('customer_name')->nullable()->after('email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropColumn(['payment_reference', 'payment_provider', 'phone', 'email', 'customer_name']);
        });
    }
};
