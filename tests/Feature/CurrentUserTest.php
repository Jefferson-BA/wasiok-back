<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_read_the_current_user(): void
    {
        $this->getJson(route('user.show'))->assertUnauthorized();
    }

    public function test_verified_users_can_read_their_profile_without_credentials(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->getJson(route('user.show'))
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('two_factor_secret')
            ->assertJsonMissingPath('two_factor_recovery_codes')
            ->assertJsonMissingPath('remember_token');
    }
}
