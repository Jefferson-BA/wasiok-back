<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable();
            $table->unique(['owner_profile_id', 'idempotency_key']);
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->unsignedSmallInteger('retention_priority')->nullable();
        });

        Schema::table('tenant_profiles', function (Blueprint $table) {
            $table->uuid('university_confirmation_reference')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_profiles', fn (Blueprint $table) => $table->dropColumn('university_confirmation_reference'));
        Schema::table('listings', fn (Blueprint $table) => $table->dropColumn('retention_priority'));
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['owner_profile_id', 'idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
