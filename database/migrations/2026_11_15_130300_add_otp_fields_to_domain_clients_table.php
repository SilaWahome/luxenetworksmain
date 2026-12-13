<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domain_clients', function (Blueprint $table) {
            if (!Schema::hasColumn('domain_clients', 'otp_code')) {
                $table->string('otp_code', 10)->nullable()->after('password');
            }
            if (!Schema::hasColumn('domain_clients', 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
            }
            if (!Schema::hasColumn('domain_clients', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('otp_expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('domain_clients', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('domain_clients', 'otp_code') ? 'otp_code' : null,
                Schema::hasColumn('domain_clients', 'otp_expires_at') ? 'otp_expires_at' : null,
                Schema::hasColumn('domain_clients', 'email_verified_at') ? 'email_verified_at' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

