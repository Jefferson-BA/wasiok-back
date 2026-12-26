<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Http\Requests\Api\Accounts\PasswordRecoveryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class PasswordRecoveryController
{
    public function sendPasswordReset(PasswordRecoveryRequest $request): JsonResponse
    {
        Password::broker(config('fortify.passwords'))->sendResetLink($request->validated());

        return response()->json(['message' => 'Si el correo pertenece a una cuenta, recibirás las instrucciones de recuperación.']);
    }
}
