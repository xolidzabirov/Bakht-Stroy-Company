<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Exceptions\InvalidResetCodeException;
use App\Modules\Auth\Support\VerificationCodes;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Checks the reset code, sets the new password and signs the user out everywhere.
 */
final class ResetPassword
{
    public function handle(string $email, string $code, string $password): void
    {
        $user = User::query()->byEmail($email)->first();

        if ($user === null || $user->isBlocked()) {
            throw new InvalidResetCodeException;
        }

        DB::transaction(function () use ($user, $code, $password): void {
            if (! VerificationCodes::passwordReset()->consume($user->email, $code)) {
                throw new InvalidResetCodeException;
            }

            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
        });
    }
}
