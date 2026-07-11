<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('owner_name')->nullable()->after('name');
            $table->unsignedInteger('notification_days_before_expiry')->default(7)->after('status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('market_owner')->after('tenant_id');
            $table->foreignId('customer_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['role', 'must_change_password', 'password_changed_at']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['owner_name', 'notification_days_before_expiry']);
        });
    }
};
