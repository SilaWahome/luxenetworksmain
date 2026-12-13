<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_client_id')->constrained('domain_clients')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('domain_name');
            $table->decimal('base_price_usd', 10, 2);
            $table->decimal('markup_usd', 10, 2)->default(3.00);
            $table->decimal('total_price_usd', 10, 2);
            $table->string('status')->default('pending_approval');
            $table->string('nameservers')->nullable();
            $table->text('registrar_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_orders');
    }
};

