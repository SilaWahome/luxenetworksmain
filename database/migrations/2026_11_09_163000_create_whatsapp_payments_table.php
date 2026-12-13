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
        if (!Schema::hasTable('whatsapp_payments')) {
            Schema::create('whatsapp_payments', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 64)->unique()->index();
                $table->string('phone', 30)->index();
                $table->string('customer_name')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('currency', 10)->default('KES'); // 'KES' or 'UGX'
                $table->string('gateway', 20)->default('paystack'); // 'paystack' or 'iotech'
                $table->string('purpose')->default('General Payment'); // e.g., 'VPS Hosting', 'Web Development', 'Invoice Payment'
                $table->string('status', 30)->default('pending')->index(); // 'pending', 'paid', 'failed', 'cancelled'
                $table->timestamp('paid_at')->nullable();
                $table->string('paystack_reference')->nullable()->index();
                $table->string('payment_reference')->nullable()->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_payments');
    }
};

