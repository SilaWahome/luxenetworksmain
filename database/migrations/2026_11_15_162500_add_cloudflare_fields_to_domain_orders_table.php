<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('domain_orders', 'cloudflare_zone_id')) {
                $table->string('cloudflare_zone_id', 64)->nullable()->after('nameservers');
            }
            if (!Schema::hasColumn('domain_orders', 'cloudflare_status')) {
                $table->string('cloudflare_status', 32)->nullable()->after('cloudflare_zone_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('domain_orders', function (Blueprint $table) {
            foreach (['cloudflare_status', 'cloudflare_zone_id'] as $col) {
                if (Schema::hasColumn('domain_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

