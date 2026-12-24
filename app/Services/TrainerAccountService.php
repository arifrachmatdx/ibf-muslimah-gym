<?php

namespace App\Services;

use App\Models\Trainer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class TrainerAccountService
{
    public function syncAccount(Trainer $trainer, ?string $email, ?string $password, bool $requirePasswordForNew = false): void
    {
        $email = filled($email) ? strtolower(trim($email)) : null;

        if (! $email) {
            if ($requirePasswordForNew && ! $trainer->user_id) {
                throw ValidationException::withMessages([
                    'account_email' => 'Email akun login PT wajib diisi.',
                ]);
            }

            return;
        }

        validator(
            ['account_email' => $email, 'account_password' => $password],
            [
                'account_email' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($trainer->user_id),
                ],
                'account_password' => [
                    $trainer->user_id ? 'nullable' : 'required',
                    'string',
                    'min:8',
                ],
            ],
            [],
            [
                'account_email' => 'email akun',
                'account_password' => 'kata sandi',
            ]
        )->validate();

        if ($requirePasswordForNew && ! $trainer->user_id && blank($password)) {
            throw ValidationException::withMessages([
                'account_password' => 'Kata sandi akun login PT wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($trainer, $email, $password): void {
            if ($trainer->user_id) {
                $user = User::query()->findOrFail($trainer->user_id);
                $user->fill([
                    'name' => $trainer->name,
                    'email' => $email,
                ]);

                if (filled($password)) {
                    $user->password = $password;
                }

                $user->save();
                $user->syncRoles(['trainer']);
                $user->refreshCodeFromRoles(force: false);

                return;
            }

            $user = new User([
                'name' => $trainer->name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->auto_code_role = 'trainer';
            $user->save();
            $user->assignRole('trainer');

            $trainer->update(['user_id' => $user->id]);
        });
    }
}
