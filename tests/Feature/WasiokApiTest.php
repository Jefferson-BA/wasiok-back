<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\OwnerBenefit;
use App\Models\OwnerProfile;
use App\Models\Permission;
use App\Models\UniversityDomain;
use App\Models\User;
use App\Notifications\VerifyUniversityEmail;
use App\Services\Listings\ListingMaintenance;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class WasiokApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Notification::fake();
        Storage::fake('verification_documents');
    }

    public function test_catalog_is_public_and_contact_records_one_attempt(): void
    {
        [$owner, $listing] = $this->draft();
        $this->actingAs($owner)->postJson("/api/v1/owner/listings/{$listing->id}/publish")->assertOk();
        auth()->forgetGuards();

        $this->getJson('/api/v1/listings?district=Pueblo%20Libre&max_rent_cents=70000')
            ->assertOk()->assertJsonPath('data.0.public_area', 'Cerca del parque')
            ->assertJsonMissingPath('data.0.exact_address')
            ->assertJsonMissingPath('data.0.whatsapp_number');

        $this->postJson("/api/v1/listings/{$listing->id}/contact")->assertUnauthorized();

        $tenant = $this->user(RoleCode::Tenant);
        $this->actingAs($tenant)->postJson("/api/v1/listings/{$listing->id}/contact")
            ->assertOk()->assertJsonPath('data.url', 'https://wa.me/51911111111');
        $this->assertDatabaseHas('whatsapp_clicks', ['listing_id' => $listing->id, 'user_id' => $tenant->id]);
        $this->assertDatabaseCount('whatsapp_clicks', 1);
    }

    public function test_publication_limit_preserves_draft_and_occurs_inside_the_owner_workflow(): void
    {
        [$owner, $first] = $this->draft();
        $property = $first->room->property;
        $second = $property->rooms()->create(['reference' => 'B'])->listing()->create(['title' => 'B', 'monthly_rent_cents' => 50000, 'status' => 'draft']);
        $third = $property->rooms()->create(['reference' => 'C'])->listing()->create(['title' => 'C', 'monthly_rent_cents' => 50000, 'status' => 'draft']);

        foreach ([$first, $second] as $listing) {
            $this->actingAs($owner)->postJson("/api/v1/owner/listings/{$listing->id}/publish")->assertOk();
        }

        $this->postJson("/api/v1/owner/listings/{$third->id}/publish")
            ->assertConflict()->assertJsonPath('code', 'PUBLICATION_LIMIT_REACHED');
        $this->assertDatabaseHas('listings', ['id' => $third->id, 'status' => 'draft']);
    }

    public function test_checkout_and_local_confirmation_are_idempotent_and_use_the_contracted_price(): void
    {
        config(['wasiok.payment_driver' => 'local']);
        $owner = $this->user(RoleCode::Owner);
        $body = ['plan_code' => 'super_premium', 'idempotency_key' => (string) Str::uuid()];
        $first = $this->actingAs($owner)->postJson('/api/v1/owner/checkout', $body)
            ->assertCreated()->assertJsonPath('data.amount_cents', 4990);
        $purchase = $first->json('data.reference');
        $this->postJson('/api/v1/owner/checkout', $body)->assertOk()->assertJsonPath('data.reference', $purchase);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('owner_benefits', 0);

        $this->postJson("/api/v1/owner/purchases/$purchase/confirm-test")->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->postJson("/api/v1/owner/purchases/$purchase/confirm-test")->assertOk();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('owner_benefits', 3);
        $this->assertDatabaseHas('owner_benefits', ['type' => 'verified_badge', 'expires_at' => null]);
        $this->getJson('/api/v1/owner/benefits')->assertOk()->assertJsonPath('data.publication_capacity', 4);
    }

    public function test_documents_are_private_and_revocation_pauses_affected_listings(): void
    {
        [$owner, $listing] = $this->draft();
        $property = $listing->room->property;
        $document = $property->latestDocument;
        Storage::disk('verification_documents')->put($document->private_path, '%PDF test');

        $this->actingAs($owner)->postJson("/api/v1/owner/listings/{$listing->id}/publish")->assertOk();
        $this->actingAs($this->user(RoleCode::Tenant))
            ->getJson("/api/v1/documents/property/{$document->id}/download")->assertForbidden();

        $reviewer = $this->user(RoleCode::Admin);
        $reviewer->permissions()->attach(Permission::query()->where('code', 'documents.review')->firstOrFail());
        $this->actingAs($reviewer)->get("/api/v1/documents/property/{$document->id}/download")->assertDownload();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $reviewer->id, 'event' => 'document.downloaded']);

        $this->patchJson("/api/v1/admin/documents/property/{$document->id}", [
            'status' => 'revoked', 'reason' => 'Documento revocado',
        ])->assertOk()->assertJsonMissingPath('data.private_path');
        $this->getJson("/api/v1/listings/{$listing->id}")->assertNotFound();
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'paused', 'pause_reason' => 'documents_revoked']);

        $this->actingAs($owner)->post("/api/v1/owner/properties/{$property->id}/documents", [
            'kind' => 'water', 'file' => UploadedFile::fake()->create('recibo.pdf', 20, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('data.revision', 2)->assertJsonMissingPath('data.private_path');
    }

    public function test_pending_document_queues_identify_the_same_owner_account(): void
    {
        $reviewer = $this->user(RoleCode::Admin);
        [$owner, $listing] = $this->draft();
        $profile = $owner->ownerProfile;
        $property = $listing->room->property;
        $identity = $profile->documents()->create(['revision' => 2, 'private_path' => 'dni-pending.pdf', 'status' => 'pending']);
        $receipt = $property->documents()->create(['revision' => 2, 'kind' => 'water', 'private_path' => 'receipt-pending.pdf', 'status' => 'pending']);

        $this->assertNotSame($owner->id, $profile->id);
        $this->getJson('/api/v1/admin/documents/identity')->assertUnauthorized();
        $this->actingAs($reviewer)->getJson('/api/v1/admin/documents/property')->assertForbidden();
        $reviewer->permissions()->attach(Permission::query()->where('code', 'documents.review')->firstOrFail());

        foreach (['identity' => $identity, 'property' => $receipt] as $scope => $document) {
            $this->getJson("/api/v1/admin/documents/{$scope}")->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $document->id)
                ->assertJsonPath('data.0.owner', ['id' => $owner->id, 'name' => $owner->name])
                ->assertJsonPath('data.0.created_at', $document->created_at->toAtomString())
                ->assertJsonMissingPath('data.0.private_path');
        }

        $this->actingAs($owner)->getJson('/api/v1/owner/identity-documents')->assertOk()
            ->assertJsonMissingPath('data.0.owner');
    }

    public function test_university_confirmation_requires_the_matching_session_and_signed_link(): void
    {
        $tenant = $this->user(RoleCode::Tenant);
        UniversityDomain::query()->create(['domain' => 'university.example.test', 'institution' => 'Universidad']);
        $this->actingAs($tenant)->postJson('/api/v1/auth/university-email', ['email' => 'student@university.example.test'])->assertAccepted();
        Notification::assertSentOnDemand(VerifyUniversityEmail::class);
        $reference = $tenant->tenantProfile()->firstOrFail()->university_confirmation_reference;
        $link = URL::temporarySignedRoute('api.v1.university.verify', now()->addHour(), ['reference' => $reference]);
        $this->actingAs($this->user(RoleCode::Tenant))->getJson($link)->assertConflict();
        $this->actingAs($tenant)->getJson($link)->assertOk()->assertJsonPath('data.subtype', 'universitario');
        $this->getJson($link)->assertConflict();
    }

    public function test_only_the_superadmin_can_create_administrators_and_invite_them(): void
    {
        $payload = ['name' => 'Revisión', 'email' => 'review@example.test', 'permissions' => ['documents.review']];
        $this->actingAs($this->user(RoleCode::Admin))->postJson('/api/v1/admin/users', $payload)->assertForbidden();

        $this->actingAs($this->user(RoleCode::Superadmin))->postJson('/api/v1/admin/users', $payload)
            ->assertCreated()->assertJsonPath('data.role_code', 'admin')->assertJsonMissingPath('data.password');

        $administrator = User::query()->where('email', 'review@example.test')->firstOrFail();
        $this->assertTrue($administrator->permissions()->where('code', 'documents.review')->exists());
        $this->postJson("/api/v1/admin/users/{$administrator->id}/invite")->assertAccepted();
        Notification::assertSentTo($administrator, ResetPassword::class);
    }

    public function test_superadmin_can_search_filter_and_paginate_the_directory(): void
    {
        $tenant = $this->user(RoleCode::Tenant);
        $tenant->update(['name' => 'Encontrar por nombre']);
        $owner = $this->user(RoleCode::Owner);
        $owner->update(['email' => 'encontrar@example.test']);
        $admin = $this->user(RoleCode::Admin);
        $superadmin = $this->user(RoleCode::Superadmin);

        $this->getJson('/api/v1/admin/users?scope=all')->assertUnauthorized();
        $this->actingAs($admin)->getJson('/api/v1/admin/users?scope=all')->assertForbidden();
        $this->actingAs($superadmin)->getJson('/api/v1/admin/users?scope=all')
            ->assertOk()->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.3.role_code', 'superadmin')
            ->assertJsonMissingPath('data.0.password');

        $this->getJson('/api/v1/admin/users?scope=all&search=encontrar&per_page=1&page=2')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.id', $owner->id);
        $this->getJson('/api/v1/admin/users?scope=all&search=encontrar&role=inquilino')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $tenant->id);
        $this->getJson('/api/v1/admin/users?role=inquilino&per_page=1')
            ->assertOk()->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $admin->id)->assertJsonMissingPath('data.0.previous_role_code');
    }

    public function test_admin_role_switch_preserves_profiles_and_records_actual_changes(): void
    {
        [$owner, $listing] = $this->draft();
        $tenant = $this->user(RoleCode::Tenant);
        $favorite = $tenant->tenantProfile->favorites()->create(['listing_id' => $listing->id]);
        $superadmin = $this->user(RoleCode::Superadmin);
        $permission = Permission::query()->where('code', 'documents.review')->firstOrFail();

        $this->actingAs($this->user(RoleCode::Admin))
            ->patchJson("/api/v1/admin/users/{$owner->id}/role", ['is_admin' => true])->assertForbidden();
        $this->actingAs($superadmin)
            ->patchJson("/api/v1/admin/users/{$superadmin->id}/role", ['is_admin' => false])
            ->assertForbidden()->assertJsonPath('code', 'SUPERADMIN_ROLE_PROTECTED');

        foreach ([$owner, $tenant] as $account) {
            $role = $account->role_code->value;
            $endpoint = "/api/v1/admin/users/{$account->id}/role";
            $this->patchJson($endpoint, ['is_admin' => true])->assertOk()
                ->assertJsonPath('data.role_code', 'admin')->assertJsonPath('data.previous_role_code', $role);
            $this->putJson("/api/v1/admin/users/{$account->id}/permissions", ['permissions' => [$permission->code]])->assertNoContent();
            $this->patchJson($endpoint, ['is_admin' => true])->assertOk()->assertJsonPath('data.permissions.0', $permission->code);
            $this->patchJson($endpoint, ['is_admin' => false])->assertOk()
                ->assertJsonPath('data.role_code', $role)->assertJsonPath('data.previous_role_code', null)
                ->assertJsonPath('data.permissions', []);
            $this->patchJson($endpoint, ['is_admin' => false])->assertOk();
            $this->putJson("/api/v1/admin/users/{$account->id}/permissions", ['permissions' => [$permission->code]])->assertForbidden();
            $this->assertDatabaseHas('audit_logs', [
                'actor_id' => $superadmin->id, 'subject_type' => User::class, 'subject_id' => $account->id,
                'event' => 'user.role_changed',
            ]);
        }

        $this->assertSame(4, AuditLog::query()->where('event', 'user.role_changed')->count());
        $this->assertDatabaseHas('owner_profiles', ['id' => $owner->ownerProfile->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('properties', ['owner_profile_id' => $owner->ownerProfile->id]);
        $this->assertDatabaseHas('favorites', ['id' => $favorite->id, 'tenant_profile_id' => $tenant->tenantProfile->id]);
    }

    public function test_direct_administrator_requires_a_destination_role(): void
    {
        $admin = $this->user(RoleCode::Admin);
        $endpoint = "/api/v1/admin/users/{$admin->id}/role";
        $this->actingAs($this->user(RoleCode::Superadmin))
            ->patchJson($endpoint, ['is_admin' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('fallback_role');
        $this->patchJson($endpoint, ['is_admin' => false, 'fallback_role' => 'superadmin'])
            ->assertUnprocessable()->assertJsonValidationErrors('fallback_role');
        $this->patchJson($endpoint, ['is_admin' => false, 'fallback_role' => 'propietario'])
            ->assertOk()->assertJsonPath('data.role_code', 'propietario');
        $this->assertDatabaseHas('owner_profiles', ['user_id' => $admin->id]);
    }

    public function test_scheduler_uses_the_quota_then_expires_listings(): void
    {
        [$owner, $listing] = $this->draft();
        $this->actingAs($owner)->postJson("/api/v1/owner/listings/{$listing->id}/publish")->assertOk();
        $this->travel(12)->days();
        $lifecycle = app(ListingMaintenance::class);
        $lifecycle->processOwner($owner->ownerProfile->id);
        $this->assertNotNull($listing->fresh()->reminder_sent_at);
        $this->travel(2)->days();
        $lifecycle->processOwner($owner->ownerProfile->id);
        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'expired']);
    }

    public function test_expired_capacity_keeps_the_selected_listing_and_then_the_oldest(): void
    {
        config(['wasiok.payment_driver' => 'local']);
        [$owner, $first] = $this->draft();
        $property = $first->room->property;
        $second = $property->rooms()->create(['reference' => 'B'])->listing()->create(['title' => 'B', 'monthly_rent_cents' => 50000, 'status' => 'draft']);
        $third = $property->rooms()->create(['reference' => 'C'])->listing()->create(['title' => 'C', 'monthly_rent_cents' => 50000, 'status' => 'draft']);

        $this->actingAs($owner);
        $purchase = $this->postJson('/api/v1/owner/checkout', [
            'plan_code' => 'extra_slot', 'idempotency_key' => (string) Str::uuid(),
        ])->assertCreated()->json('data.reference');
        $this->postJson("/api/v1/owner/purchases/$purchase/confirm-test")->assertOk();

        foreach ([$first, $second, $third] as $listing) {
            $this->postJson("/api/v1/owner/listings/{$listing->id}/publish")->assertOk();
        }

        $this->putJson('/api/v1/owner/listings/retention', ['listing_ids' => [$third->id]])->assertNoContent();
        OwnerBenefit::query()->update(['expires_at' => now()->subMinute()]);
        app(ListingMaintenance::class)->processOwner($owner->ownerProfile->id);

        $this->assertDatabaseHas('listings', ['id' => $first->id, 'status' => 'published']);
        $this->assertDatabaseHas('listings', ['id' => $second->id, 'status' => 'paused', 'pause_reason' => 'quota_expired']);
        $this->assertDatabaseHas('listings', ['id' => $third->id, 'status' => 'published']);
    }

    private function user(RoleCode $role): User
    {
        $user = User::factory()->create(['role_code' => $role]);

        if ($role === RoleCode::Owner) {
            $user->ownerProfile()->create(['whatsapp_number' => '51911111111']);
        } elseif ($role === RoleCode::Tenant) {
            $user->tenantProfile()->create();
        }

        return $user;
    }

    /** @return array{User, Listing} */
    private function draft(): array
    {
        $user = $this->user(RoleCode::Owner);
        $owner = OwnerProfile::query()->where('user_id', $user->id)->firstOrFail();
        $owner->documents()->create(['revision' => 1, 'private_path' => 'dni.pdf', 'status' => 'approved']);
        $property = $owner->properties()->create([
            'city' => 'Lima', 'district' => 'Pueblo Libre', 'public_area' => 'Cerca del parque', 'exact_address' => 'Privada 123',
        ]);
        $property->documents()->create(['revision' => 1, 'kind' => 'electricity', 'private_path' => 'recibo.pdf', 'status' => 'approved']);
        $room = $property->rooms()->create(['reference' => 'A']);

        return [$user, $room->listing()->create(['title' => 'Cuarto en Lima', 'monthly_rent_cents' => 65000, 'status' => 'draft'])];
    }
}
