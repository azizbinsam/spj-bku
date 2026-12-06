<?php

namespace Tests\Feature\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Meniru Google: Socialite dibuat mengembalikan pengguna Google palsu,
     * sehingga tes tidak menghubungi Google sungguhan.
     */
    private function fakeGoogleUser(
        string $id,
        string $email,
        bool $emailVerified = true,
        string $name = 'Budi Santoso',
    ): void {
        $googleUser = new GoogleUser;
        $googleUser->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
        ]);
        $googleUser->setRaw(['email_verified' => $emailVerified]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirect_sends_visitor_to_google(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_new_user_is_created_verified_and_logged_in(): void
    {
        $this->fakeGoogleUser('google-123', 'baru@contoh.test');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'baru@contoh.test')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotEmpty($user->password);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-123',
        ]);
    }

    public function test_verified_existing_user_gets_google_linked(): void
    {
        $user = User::factory()->create(['email' => 'lama@contoh.test']);

        $this->fakeGoogleUser('google-456', 'lama@contoh.test');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::where('email', 'lama@contoh.test')->count());
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider_user_id' => 'google-456',
        ]);
    }

    public function test_unverified_existing_user_is_not_linked(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'belum@contoh.test']);

        $this->fakeGoogleUser('google-789', 'belum@contoh.test');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_already_linked_google_account_logs_in_the_linked_user(): void
    {
        $user = User::factory()->create(['email' => 'tertaut@contoh.test']);
        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-111',
            'provider_email' => 'tertaut@contoh.test',
        ]);

        // Email di Google berubah, tetapi akun Google-nya sama.
        $this->fakeGoogleUser('google-111', 'email-baru@contoh.test');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_email_not_verified_by_google_is_rejected(): void
    {
        $this->fakeGoogleUser('google-222', 'palsu@contoh.test', emailVerified: false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'palsu@contoh.test']);
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_cancelled_login_returns_to_login_without_calling_google(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_logged_in_user_cannot_use_google_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('auth.google'))->assertRedirect();
    }

    public function test_database_rejects_the_same_google_account_for_two_users(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        SocialAccount::create([
            'user_id' => $first->id,
            'provider' => 'google',
            'provider_user_id' => 'google-333',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        SocialAccount::create([
            'user_id' => $second->id,
            'provider' => 'google',
            'provider_user_id' => 'google-333',
        ]);
    }
}
