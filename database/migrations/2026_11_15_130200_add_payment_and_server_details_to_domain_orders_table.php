<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('domain_orders', 'payment_status')) {
                $table->string('payment_status')->default('unpaid')->after('status');
            }
            if (!Schema::hasColumn('domain_orders', 'paystack_reference')) {
                $table->string('paystack_reference')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('domain_orders', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->nullable()->after('paystack_reference');
            }
            if (!Schema::hasColumn('domain_orders', 'paid_currency')) {
                $table->string('paid_currency', 10)->nullable()->after('paid_amount');
            }
            if (!Schema::hasColumn('domain_orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('paid_currency');
            }
            if (!Schema::hasColumn('domain_orders', 'server_details')) {
                $table->text('server_details')->nullable()->after('nameservers');
            }
        });
    }

    public function down(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('domain_orders', 'payment_status') ? 'payment_status' : null,
                Schema::hasColumn('domain_orders', 'paystack_reference') ? 'paystack_reference' : null,
                Schema::hasColumn('domain_orders', 'paid_amount') ? 'paid_amount' : null,
                Schema::hasColumn('domain_orders', 'paid_currency') ? 'paid_currency' : null,
                Schema::hasColumn('domain_orders', 'paid_at') ? 'paid_at' : null,
                Schema::hasColumn('domain_orders', 'server_details') ? 'server_details' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

