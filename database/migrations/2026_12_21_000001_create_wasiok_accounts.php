<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->enum('code', ['superadmin', 'admin', 'propietario', 'inquilino'])->primary();
        });

        DB::table('roles')->insert([
            ['code' => 'superadmin'],
            ['code' => 'admin'],
            ['code' => 'propietario'],
            ['code' => 'inquilino'],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role_code', ['superadmin', 'admin', 'propietario', 'inquilino'])
                ->default('inquilino');
            $table->foreign('role_code')->references('code')->on('roles');
            $table->timestamp('suspended_at')->nullable();
            $table->index(['role_code', 'suspended_at']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
        });

        Schema::create('permission_user', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });

        Schema::create('university_domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 253)->unique();
            $table->string('institution');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('owner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('whatsapp_number', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('subtype', ['normal', 'universitario'])->default('normal');
            $table->foreignId('university_domain_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('university_email')->nullable()->unique();
            $table->enum('university_confirmation_status', ['unconfirmed', 'pending', 'confirmed'])
                ->default('unconfirmed');
            $table->timestamp('university_confirmed_at')->nullable();
            $table->timestamps();
        });

        DB::table('tenant_profiles')->insertUsing(
            ['user_id', 'created_at', 'updated_at'],
            DB::table('users')->select('id', 'created_at', 'updated_at')->where('role_code', 'inquilino'),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_profiles');
        Schema::dropIfExists('owner_profiles');
        Schema::dropIfExists('university_domains');
        Schema::dropIfExists('permission_user');
        Schema::dropIfExists('permissions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_code']);
            $table->dropIndex(['role_code', 'suspended_at']);
            $table->dropColumn(['role_code', 'suspended_at']);
        });

        Schema::dropIfExists('roles');
    }
};
