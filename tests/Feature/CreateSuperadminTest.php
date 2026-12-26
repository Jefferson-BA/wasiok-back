<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateSuperadminTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_creates_and_audits_a_superadmin(): void
    {
        $password = 'LocalTest-Only!42';

        $this->artisan('wasiok:superadmin')
            ->expectsQuestion('Nombre', 'Administrador de prueba')
            ->expectsQuestion('Correo electrónico', 'ADMIN@EXAMPLE.TEST')
            ->expectsQuestion('Contraseña', $password)
            ->expectsQuestion('Repite la contraseña', $password)
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame(RoleCode::Superadmin, $user->role_code);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'superadmin.provisioned',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => null,
        ]);
    }
}
