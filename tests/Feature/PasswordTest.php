<?php

namespace Tests\Feature;

use App\Actions\InviteStaff;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Notifications\SetPasswordLink;
use App\Notifications\FundraiserAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = 'three happy words';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function form(User $user, string $token, array $change = []): array
    {
        return [...['token' => $token, 'email' => $user->email, 'password' => self::NEW, 'password_confirmation' => self::NEW], ...$change];
    }

    public function test_a_new_person_gets_a_link_and_sets_a_password(): void
    {
        [$user, $url] = app(InviteStaff::class)->handle('Rana', 'Rana@Example.com', UserRole::Admin);

        Notification::assertSentTo($user, SetPasswordLink::class, fn ($mail) => $mail->toMail($user)->actionUrl === $url);
        $this->assertSame('rana@example.com', $user->email);
        $this->get($url)->assertOk()->assertSee('Set your password')->assertSee('rana@example.com');

        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->post('/admin/set-password', $this->form($user, $token))->assertRedirect('/admin/login');

        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->assertFalse($user->fresh()->isSuperAdmin());
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert) => $alert->subject === 'Fundraiser admin registration completed');
    }

    public function test_an_invite_link_works_once_and_for_seven_days(): void
    {
        [$user] = app(InviteStaff::class)->handle('Rana', 'rana@example.com', UserRole::Admin);

        $token = Password::broker('invites')->createToken($user);
        $this->travel(8)->days();
        $this->post('/admin/set-password', $this->form($user, $token))->assertSessionHasErrors('password');

        $token = Password::broker('invites')->createToken($user);
        $this->travel(6)->days();
        $this->post('/admin/set-password', $this->form($user, $token))->assertSessionHasNoErrors();
        $this->post('/admin/set-password', $this->form($user, $token))->assertSessionHasErrors('password');
    }

    public function test_a_forgotten_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/forgot-password', ['email' => $user->email])->assertSessionHas('good');

        $link = null;
        Notification::assertSentTo($user, ResetPasswordLink::class, function ($mail) use ($user, &$link) {
            $link = $mail->toMail($user)->actionUrl;

            return true;
        });
        $this->get($link)->assertOk()->assertSee('Choose a new password');

        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->post('/admin/reset-password', $this->form($user, $token))->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
    }

    public function test_an_unknown_or_turned_off_email_gets_the_same_answer_and_no_mail(): void
    {
        $known = User::factory()->create();
        $off = User::factory()->turnedOff()->create();

        $answers = collect([$known->email, $off->email, 'nobody@example.com'])->map(
            fn ($email) => $this->post('/admin/forgot-password', ['email' => $email])->getSession()->get('good'),
        );

        $this->assertCount(1, $answers->unique());
        Notification::assertNothingSentTo($off);
        Notification::assertCount(1);
    }

    public function test_short_and_different_passwords_are_refused(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);

        $this->post('/admin/reset-password', $this->form($user, $token, ['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['password' => 'Please use at least 12 letters or numbers.']);
        $this->post('/admin/reset-password', $this->form($user, $token, ['password_confirmation' => 'something else']))
            ->assertSessionHasErrors(['password' => 'The two passwords are not the same. Please type them again.']);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_command_makes_a_super_admin_once(): void
    {
        $this->artisan('staff:invite-super-admin', ['name' => 'Sam', 'email' => 'sam@example.com'])->assertSuccessful();
        $this->assertTrue(User::firstWhere('email', 'sam@example.com')->isSuperAdmin());

        $this->artisan('staff:invite-super-admin', ['name' => 'Sam', 'email' => 'SAM@example.com'])->assertFailed();
        $this->artisan('staff:invite-super-admin', ['name' => 'Sam', 'email' => 'not-an-email'])->assertFailed();
    }
}
