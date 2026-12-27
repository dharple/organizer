<?php

namespace Tests\Feature\Http;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;

class LoginTest extends TestCase
{
    /**
     * Migrates a fresh in-memory database and creates a user.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();

        User::create(['email' => 'known@example.com', 'password' => Hash::make('secret')]);
    }

    /**
     * Pads failed logins for unknown emails, which skip the password check, so
     * that they take as long as those for known emails.
     */
    public function testFailedLoginsArePadded(): void
    {
        $start = hrtime(true);
        $this->post('/login', ['email' => 'unknown@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGreaterThanOrEqual(500, (hrtime(true) - $start) / 1e6);
    }

    /**
     * Still accepts passwords that predate the current password policy.
     */
    public function testLogsInWithShortPassword(): void
    {
        $this->post('/login', ['email' => 'known@example.com', 'password' => 'secret'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }

    /**
     * Rejects an array in place of the password the same way for known and
     * unknown emails, so that the response doesn't reveal which exist.
     */
    public function testNonStringPasswordDoesNotRevealUsers(): void
    {
        foreach (['known@example.com', 'unknown@example.com'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => ['x']])
                ->assertRedirect()
                ->assertSessionHasErrors(['password' => 'The password field must be a string.'])
                ->assertSessionDoesntHaveErrors('email');
        }

        $this->assertGuest();
    }
}
