<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetDemoPasswordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_the_password_of_demo_accounts_only(): void
    {
        $demo = User::factory()->create(['email' => 'admin@cargotrace.test', 'password' => 'password']);
        $other = User::factory()->create(['email' => 'someone@example.com', 'password' => 'unchanged-secret']);

        $this->artisan('ravuel:demo-passwords', ['password' => 'a-long-unique-passphrase'])
            ->expectsOutputToContain('Updated 1 account(s)')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('a-long-unique-passphrase', $demo->fresh()->password));
        $this->assertFalse(Hash::check('password', $demo->fresh()->password));
        $this->assertTrue(Hash::check('unchanged-secret', $other->fresh()->password));
    }

    public function test_it_rejects_short_passwords(): void
    {
        $demo = User::factory()->create(['email' => 'admin@cargotrace.test', 'password' => 'password']);

        $this->artisan('ravuel:demo-passwords', ['password' => 'short'])->assertFailed();

        $this->assertTrue(Hash::check('password', $demo->fresh()->password));
    }

    public function test_it_supports_a_custom_domain(): void
    {
        $user = User::factory()->create(['email' => 'demo@school.test', 'password' => 'password']);

        $this->artisan('ravuel:demo-passwords', ['password' => 'a-long-unique-passphrase', '--domain' => 'school.test'])
            ->assertSuccessful();

        $this->assertTrue(Hash::check('a-long-unique-passphrase', $user->fresh()->password));
    }
}
