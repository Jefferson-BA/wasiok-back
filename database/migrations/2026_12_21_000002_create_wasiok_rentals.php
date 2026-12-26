<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_profile_id')->constrained()->restrictOnDelete();
            $table->string('city', 100);
            $table->string('district', 100);
            $table->string('public_area', 160);
            $table->text('exact_address');
            $table->timestamps();
            $table->index(['city', 'district']);
        });

        Schema::create('owner_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_profile_id')->constrained()->restrictOnDelete();
            $this->documentColumns($table);
            $table->unique(['owner_profile_id', 'revision']);
            $table->index(['owner_profile_id', 'status']);
        });

        Schema::create('property_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->enum('kind', ['electricity', 'water']);
            $this->documentColumns($table);
            $table->unique(['property_id', 'revision']);
            $table->index(['property_id', 'status']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->string('reference', 80);
            $table->unsignedSmallInteger('size_square_metres')->nullable();
            $table->timestamps();
            $table->unique(['property_id', 'reference']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->unique()->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->unsignedInteger('monthly_rent_cents');
            $table->enum('status', ['draft', 'published', 'expired', 'rented', 'paused'])->default('draft');
            $table->string('pause_reason', 80)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('availability_confirmed_at')->nullable();
            $table->timestamp('reminder_due_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at', 'id']);
            $table->index(['status', 'reminder_due_at', 'reminder_sent_at']);
            $table->index(['status', 'monthly_rent_cents', 'id']);
            $table->index(['status', 'published_at', 'id']);
        });

        Schema::create('listing_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('storage_path')->unique();
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['listing_id', 'position']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('listing_service', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->primary(['listing_id', 'service_id']);
        });
    }

    private function documentColumns(Blueprint $table): void
    {
        $table->unsignedSmallInteger('revision');
        $table->string('private_path')->unique();
        $table->enum('status', ['pending', 'approved', 'rejected', 'revoked'])->default('pending');
        $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('reviewed_at')->nullable();
        $table->text('rejection_reason')->nullable();
        $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('revoked_at')->nullable();
        $table->text('revocation_reason')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_service');
        Schema::dropIfExists('services');
        Schema::dropIfExists('listing_photos');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('owner_documents');
        Schema::dropIfExists('properties');
    }
};
