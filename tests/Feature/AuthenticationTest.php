<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_regenerates_the_session_and_sets_the_remember_cookie(): void
    {
        $user = User::factory()->create();
        $this->withSession(['sign_in_marker' => 'retained']);
        $session = $this->app['session.store'];
        $previousId = $session->getId();
        $recaller = Auth::guard('web')->getRecallerName();

        $this->withCookie($session->getName(), $previousId)->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirectToRoute('dashboard')
            ->assertCookie($recaller)
            ->assertSessionHas('sign_in_marker', 'retained');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousId, $session->getId());
        $this->assertNotEmpty($user->refresh()->remember_token);
    }

    public function test_login_returns_the_same_error_for_wrong_password_unknown_email_and_inactive_account(): void
    {
        $active = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);

        foreach ([
            [$active->email, 'wrong-password'],
            ['missing-account@example.test', 'password'],
            [$inactive->email, 'password'],
        ] as [$email, $password]) {
            $this->fromRoute('login')->post(route('login.store'), compact('email', 'password'))
                ->assertRedirectToRoute('login')
                ->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.']);
            $this->assertGuest();
        }
    }

    public function test_login_does_not_accept_a_bcrypt_password_with_an_ignored_suffix(): void
    {
        $password = str_repeat('ç', 36);
        $user = User::factory()->create(['password' => $password]);

        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => $password.'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_throttles_the_sixth_attempt_for_the_same_account_and_ip(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.store'), [
                'email' => $attempt % 2 === 0 ? $user->email : strtoupper($user->email),
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertTooManyRequests()->assertHeader('Retry-After');

        $this->assertGuest();
    }

    public function test_unapproved_users_can_authenticate_and_are_sent_to_the_status_page(): void
    {
        $user = User::factory()->create(['approval_status' => ApprovalStatus::Pending]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirectToRoute('approval.status');

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['private_marker' => 'remove']);
        $session = $this->app['session.store'];
        $previousId = $session->getId();
        $previousToken = $session->token();

        $this->withCookie($session->getName(), $previousId)->post(route('logout'))
            ->assertRedirectToRoute('login')
            ->assertSessionMissing('private_marker');

        $this->assertGuest();
        $this->assertNotSame($previousId, $session->getId());
        $this->assertNotEmpty($session->token());
        $this->assertNotSame($previousToken, $session->token());
    }

    public function test_login_form_uses_csrf_and_requires_valid_credentials(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('name="_token"', false);

        $this->fromRoute('login')->post(route('login.store'), ['email' => ['invalid']])
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->get(route('login'))->assertOk();
    }
}
