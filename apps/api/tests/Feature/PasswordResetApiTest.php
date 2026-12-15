<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetApiTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = "If there's a Tasklane account for that email, we've sent it a link to reset the password.";

    public function test_asking_for_a_link_emails_one_that_opens_the_web_app(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://app.example.com', 'app.name' => 'Tasklane']);
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'Sam@Example.com'])
            ->assertOk()
            ->assertJson(['message' => self::GENERIC]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);
            $html = (string) $mail->render();

            $this->assertSame('Reset your Tasklane password', $mail->subject);
            $this->assertSame(
                'https://app.example.com/reset-password?token='.$notification->token.'&email=sam%40example.com',
                $mail->actionUrl,
            );
            $this->assertStringContainsString('60 minutes', $html);
            $this->assertStringNotContainsString('Laravel', $html);

            return true;
        });
    }

    public function test_an_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJson(['message' => self::GENERIC]);

        Notification::assertNothingSent();
    }

    public function test_asking_again_straight_away_gives_the_same_answer_without_another_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJson(['message' => self::GENERIC]);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_the_email_is_required_and_must_look_like_one(): void
    {
        $this->postJson('/api/auth/forgot-password', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_a_valid_link_sets_the_password_and_logs_out_everywhere(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $user->createToken('Chrome on Windows');
        $user->createToken('Safari on iPhone');
        $token = Password::createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'SAM@example.com',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertOk()->assertJson(['message' => 'Your password has been changed.']);

        $user->refresh();
        $this->assertTrue(Hash::check('a-new-password', $user->password));
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/auth/login', ['email' => 'sam@example.com', 'password' => 'a-new-password'])->assertOk();

        // The link works once
        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'sam@example.com',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
    }

    public function test_a_wrong_or_expired_link_is_refused(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $body = fn (string $token, string $email) => [
            'token' => $token,
            'email' => $email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ];

        $this->postJson('/api/auth/reset-password', $body('made-up', $user->email))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        // Another account's link doesn't work for this one
        $this->postJson('/api/auth/reset-password', $body(Password::createToken($other), $user->email))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->postJson('/api/auth/reset-password', $body($token, $user->email))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        $this->assertFalse(Hash::check('a-new-password', $user->fresh()->password));
    }

    public function test_the_new_password_follows_the_sign_up_rules(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }
}
