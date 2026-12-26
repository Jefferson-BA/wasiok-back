<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => RoleCode::Tenant->value,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.show', absolute: false));
        $this->assertDatabaseHas('tenant_profiles', ['user_id' => User::where('email', 'test@example.com')->firstOrFail()->id]);
    }

    public function test_public_registration_cannot_assign_privileged_roles(): void
    {
        foreach ([RoleCode::Admin, RoleCode::Superadmin] as $role) {
            $this->postJson(route('register.store'), [
                'name' => 'Test User',
                'email' => 'privileged@example.test',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => $role->value,
            ])->assertUnprocessable()->assertJsonValidationErrors('role');

            $this->assertGuest();
        }

        $this->assertDatabaseMissing('users', ['email' => 'privileged@example.test']);
    }
}
