<?php

namespace Tests\Feature\Console\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class UserAddCommandTest extends TestCase
{
    private const EMAIL = 'test@example.com';
    private const PASSWORD = 'a-new-long-password';

    /**
     * Migrates a fresh in-memory database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->artisan('migrate')->assertSuccessful();
    }

    /**
     * Creates a user with an acceptable password.
     */
    public function testCreatesUser(): void
    {
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);

        $this->artisan('user:add', ['email' => self::EMAIL])
            ->expectsQuestion('Set password to', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $this->assertTrue(Hash::check(self::PASSWORD, User::sole()->password));
    }

    /**
     * Rejects passwords that appear in known breaches.
     */
    public function testRejectsBreachedPassword(): void
    {
        $suffix = substr(strtoupper(sha1(self::PASSWORD)), 5);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response($suffix . ':42')]);

        $this->artisan('user:add', ['email' => self::EMAIL])
            ->expectsQuestion('Set password to', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->expectsOutputToContain('data leak')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    /**
     * Rejects a password that does not match its confirmation.
     */
    public function testRejectsMismatchedConfirmation(): void
    {
        $this->artisan('user:add', ['email' => self::EMAIL])
            ->expectsQuestion('Set password to', self::PASSWORD)
            ->expectsQuestion('Confirm password', 'something else entirely')
            ->expectsOutput('The password field confirmation does not match.')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    /**
     * Rejects missing passwords and those shorter than 15 characters.
     */
    public function testRejectsShortPassword(): void
    {
        foreach ([null, '', 'fourteen chars'] as $password) {
            $this->artisan('user:add', ['email' => self::EMAIL])
                ->expectsQuestion('Set password to', $password)
                ->expectsQuestion('Confirm password', $password)
                ->assertFailed();
        }

        $this->assertSame(0, User::count());
    }
}
