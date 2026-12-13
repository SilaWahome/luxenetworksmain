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
        if (!Schema::hasTable('whatsapp_inquiries')) {
            Schema::create('whatsapp_inquiries', function (Blueprint $table) {
                $table->id();
                $table->string('phone', 30)->index();
                $table->string('name')->nullable();
                $table->string('country', 10)->default('OTHER')->index(); // 'KE', 'UG', 'OTHER'
                $table->string('category', 50)->default('inquiry')->index(); // 'inquiry', 'complaint', 'idea', 'payment', 'question'
                $table->string('service', 50)->nullable(); // 'web_development', 'vps', 'hosting', 'support', 'custom_idea'
                $table->text('message');
                $table->text('reply_sent')->nullable();
                $table->string('status', 30)->default('new'); // 'new', 'forwarded_to_admin', 'resolved'
                $table->boolean('forwarded_to_admin')->default(false);
                $table->text('admin_notes')->nullable();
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
        Schema::dropIfExists('whatsapp_inquiries');
    }
};

