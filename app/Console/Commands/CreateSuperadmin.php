<?php

namespace App\Console\Commands;

use App\Enums\RoleCode;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateSuperadmin extends Command
{
    protected $signature = 'wasiok:superadmin';

    protected $description = 'Crear una cuenta de superadmin de forma interactiva';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Ejecuta este comando en una terminal interactiva.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => trim((string) $this->ask('Nombre')),
            'email' => Str::lower(trim((string) $this->ask('Correo electrónico'))),
            'password' => $this->secret('Contraseña', false),
            'password_confirmation' => $this->secret('Repite la contraseña', false),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        /** @var array{name: string, email: string, password: string} $data */
        $data = $validator->validated();

        try {
            DB::transaction(function () use ($data): void {
                $user = new User($data);
                $user->role()->associate(RoleCode::Superadmin->value);
                $user->save();

                AuditLog::record(null, $user, 'superadmin.provisioned');
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Ya existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $this->info('Cuenta creada. Completa la verificación del correo antes de usarla.');

        return self::SUCCESS;
    }
}
