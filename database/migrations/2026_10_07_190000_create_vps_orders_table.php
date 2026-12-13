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
        Schema::create('vps_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('email');
            $table->string('hostname')->nullable();
            $table->string('os')->default('Ubuntu 24.04 LTS');
            $table->string('location')->default('EU (Germany)');
            $table->integer('vcpus');
            $table->integer('ram_gb');
            $table->integer('storage_gb');
            $table->string('plan_name');
            $table->decimal('total_price', 10, 2);
            $table->string('currency')->default('USD');
            $table->string('status')->default('pending');
            $table->string('paystack_reference')->unique();
            $table->string('payment_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vps_orders');
    }
};
