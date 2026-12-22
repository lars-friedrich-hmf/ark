<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_with_a_hashed_password(): void
    {
        $this->artisan('ark:create-admin')
            ->expectsQuestion('Name', 'Erika Beispiel')
            ->expectsQuestion('E-Mail-Adresse (dient nur als Anmeldename, es wird nichts versendet)', 'erika@example.test')
            ->expectsQuestion('Passwort (mindestens 12 Zeichen)', 'ein-langes-testpasswort')
            ->expectsQuestion('Passwort wiederholen', 'ein-langes-testpasswort')
            ->assertSuccessful();

        $user = User::firstWhere('email', 'erika@example.test');

        $this->assertTrue($user->is_admin);
        $this->assertNotSame('ein-langes-testpasswort', $user->password);
        $this->assertTrue(Hash::check('ein-langes-testpasswort', $user->password));
    }

    public function test_it_creates_nothing_when_the_passwords_differ(): void
    {
        $this->artisan('ark:create-admin')
            ->expectsQuestion('Name', 'Erika Beispiel')
            ->expectsQuestion('E-Mail-Adresse (dient nur als Anmeldename, es wird nichts versendet)', 'erika@example.test')
            ->expectsQuestion('Passwort (mindestens 12 Zeichen)', 'ein-langes-testpasswort')
            ->expectsQuestion('Passwort wiederholen', 'etwas-ganz-anderes')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
