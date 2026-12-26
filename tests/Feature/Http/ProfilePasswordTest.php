<?php

namespace Tests\Feature\Http;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

class ProfilePasswordTest extends TestCase
{
    private const CURRENT = 'current-password';
    private const REPLACEMENT = 'a-new-long-password';
    private const THROTTLED = 'Too many attempts';

    /**
     * The user whose password is changed.
     */
    private User $user;

    /**
     * Submits the password change form as the given user.
     */
    private function changePassword(mixed $current, mixed $new = self::REPLACEMENT, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->user)->post('/profile', [
            'current_password'      => $current,
            'password'              => $new,
            'password_confirmation' => $new,
        ]);
    }

    /**
     * Fakes the breached password service, listing the given password.
     */
    private function fakeBreachedPassword(string $password): void
    {
        $suffix = substr(strtoupper(sha1($password)), 5);

        Http::fake(['api.pwnedpasswords.com/*' => Http::response($suffix . ':42')]);
    }

    /**
     * Migrates a fresh in-memory database and creates a user.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->artisan('migrate')->assertSuccessful();

        $this->user = User::create(['email' => 'test@example.com', 'password' => Hash::make(self::CURRENT)]);
    }

    /**
     * Changes the password when everything is valid.
     */
    public function testChangesPassword(): void
    {
        $this->fakeBreachedPassword('something else');

        $this->changePassword(self::CURRENT)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertTrue(Hash::check(self::REPLACEMENT, $this->user->fresh()->password));
    }

    /**
     * Rejects an array in place of the current password without an error.
     */
    public function testNonStringCurrentPasswordIsHandled(): void
    {
        $this->fakeBreachedPassword('something else');

        $this->changePassword(['x'])
            ->assertRedirect()
            ->assertSessionHasErrors('current_password');
    }

    /**
     * Rejects new passwords that appear in known breaches.
     */
    public function testRejectsBreachedPassword(): void
    {
        $this->fakeBreachedPassword(self::REPLACEMENT);

        $this->changePassword(self::CURRENT)->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::CURRENT, $this->user->fresh()->password));
    }

    /**
     * Rejects new passwords shorter than 15 characters.
     */
    public function testRejectsShortPassword(): void
    {
        $this->fakeBreachedPassword('something else');

        $this->changePassword(self::CURRENT, 'fourteen chars')
            ->assertSessionHasErrors(['password' => 'The password field must be at least 15 characters.']);

        $this->assertTrue(Hash::check(self::CURRENT, $this->user->fresh()->password));
    }

    /**
     * Limits guesses at the current password, per user, even if a later guess
     * is right.
     */
    public function testThrottlesGuesses(): void
    {
        $this->fakeBreachedPassword('something else');

        for ($i = 1; $i <= 5; $i++) {
            $this->changePassword('wrong')
                ->assertSessionHasErrors(['current_password' => 'Password does not match our records']);
        }

        $response = $this->changePassword(self::CURRENT);
        $response->assertRedirect(route('profile.edit'));
        $this->followRedirects($response)->assertOk()->assertSee(self::THROTTLED);
        $this->assertTrue(Hash::check(self::CURRENT, $this->user->fresh()->password));

        $other = User::create(['email' => 'other@example.com', 'password' => Hash::make(self::CURRENT)]);
        $this->flushSession();
        $this->changePassword(self::CURRENT, user: $other)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));
    }
}
