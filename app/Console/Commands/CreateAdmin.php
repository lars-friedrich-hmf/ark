<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('ark:create-admin')]
#[Description('Legt ein Administrationskonto an. Es gibt kein Standardpasswort.')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $name = text(label: 'Name', required: true);

        $email = text(
            label: 'E-Mail-Adresse (dient nur als Anmeldename, es wird nichts versendet)',
            required: true,
            validate: fn (string $value) => $this->firstError(
                ['email' => $value],
                ['email' => ['email', 'unique:users,email']],
            ),
        );

        $password = password(
            label: 'Passwort (mindestens 12 Zeichen)',
            required: true,
            validate: fn (string $value) => $this->firstError(
                ['password' => $value],
                ['password' => [Password::min(12)]],
            ),
        );

        $confirmation = password(label: 'Passwort wiederholen', required: true);

        if (! hash_equals($password, $confirmation)) {
            $this->error('Die Passwörter stimmen nicht überein. Es wurde kein Konto angelegt.');

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['is_admin' => true])->save();

        $this->info("Administrationskonto für {$email} angelegt. Anmeldung unter ".url('/admin'));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     */
    private function firstError(array $data, array $rules): ?string
    {
        return Validator::make($data, $rules)->errors()->first() ?: null;
    }
}
