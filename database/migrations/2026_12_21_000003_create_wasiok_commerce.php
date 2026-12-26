<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->unsignedSmallInteger('publication_limit')->nullable();
            $table->unsignedSmallInteger('extra_slots')->default(0);
            $table->unsignedSmallInteger('featured_slots')->default(0);
            $table->boolean('includes_verified_badge')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->char('currency', 3)->default('PEN');
            $table->json('contracted_terms');
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'refunded'])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['owner_profile_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3)->default('PEN');
            $table->string('provider', 50);
            $table->string('provider_reference', 140);
            $table->enum('status', ['pending', 'confirmed', 'failed', 'refunded'])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_reference']);
            $table->index(['purchase_id', 'status']);
        });

        Schema::create('owner_benefits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['verified_badge', 'extra_slot', 'publication_limit', 'featured_listing']);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('expiry_notified_at')->nullable();
            $table->timestamps();
            $table->unique(['purchase_id', 'type']);
            $table->index(['type', 'expires_at', 'revoked_at']);
        });

        Schema::create('featured_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_benefit_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_settings');
        Schema::dropIfExists('featured_listings');
        Schema::dropIfExists('owner_benefits');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('plans');
    }
};
