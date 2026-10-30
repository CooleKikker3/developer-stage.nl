<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_portals_have_a_forgot_password_page(): void
    {
        $this->get('/bedrijf/password-reset/request')->assertOk();
        $this->get('/admin/password-reset/request')->assertOk();
        $this->get('/bedrijf/login')->assertSee('password-reset/request');
    }

    public function test_a_student_gets_a_reset_link_to_the_web_app(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'sam@example.com'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, config('app.web_url').'/?wachtwoord-herstellen=');
        });
    }

    public function test_unknown_email_gets_the_same_answer(): void
    {
        $known = $this->postJson('/api/forgot-password', ['email' => 'bestaat-niet@example.com'])->assertOk()->json('message');

        User::factory()->create(['email' => 'sam@example.com']);
        $this->assertSame($known, $this->postJson('/api/forgot-password', ['email' => 'sam@example.com'])->json('message'));
    }

    public function test_a_student_can_set_a_new_password_and_old_logins_stop_working(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $oldToken = $user->createToken('web')->plainTextToken;

        $this->postJson('/api/forgot-password', ['email' => 'sam@example.com']);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'sam@example.com',
            'password' => 'nieuw-wachtwoord',
            'password_confirmation' => 'nieuw-wachtwoord',
        ])->assertOk();

        $this->assertTrue(Hash::check('nieuw-wachtwoord', $user->refresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotNull($oldToken);
    }

    public function test_an_invalid_reset_code_is_refused(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/reset-password', [
            'token' => 'onzin',
            'email' => 'sam@example.com',
            'password' => 'nieuw-wachtwoord',
            'password_confirmation' => 'nieuw-wachtwoord',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
