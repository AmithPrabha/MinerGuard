<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TotpLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmed_enrollment_and_single_use_recovery(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/user/two-factor-authentication')->assertRedirect(route('password.confirm'));
        $this->post('/user/confirm-password', ['password' => 'password'])->assertRedirect();
        $this->post('/user/two-factor-authentication')->assertRedirect();
        $secret = decrypt($user->refresh()->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => 'invalid'])->assertUnprocessable();
        $this->post('/user/confirmed-two-factor-authentication', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect();
        $this->assertNotNull($user->refresh()->two_factor_confirmed_at);
        $recovery = $user->recoveryCodes()[0];
        $this->assertStringNotContainsString($recovery, $user->two_factor_recovery_codes);
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->post('/logout');
        $this->post('/login', $login)->assertRedirect(route('two-factor.login'));
        $this->postJson('/two-factor-challenge', ['code' => 'invalid'])->assertUnprocessable();
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['recovery_code' => $recovery])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->post('/login', $login)->assertRedirect(route('two-factor.login'));
        $this->postJson('/two-factor-challenge', ['recovery_code' => $recovery])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_stale_challenge_cannot_redeem_an_already_used_recovery_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $stale = $user->fresh();
        $code = $stale->recoveryCodes()[0];
        $user->replaceRecoveryCode($code);
        $this->expectException(ValidationException::class);
        $stale->replaceRecoveryCode($code);
    }

    public function test_authenticator_code_completes_password_login(): void
    {
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey();
        $user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->post('/two-factor-challenge', ['code' => $engine->getCurrentOtp($secret)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}
