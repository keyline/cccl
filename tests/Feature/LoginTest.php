<?php

namespace Tests\Feature;

use App\Models\User;
use App\Mail\LoginVerificationCode;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        config(['admin.otp_database_preview' => true]);
        Mail::fake();
    }

    public function test_staff_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/otp');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
        Mail::assertSent(LoginVerificationCode::class, 1);
        $this->get('/admin/otp')->assertDontSee('Your local verification code');
        $this->post('/admin/otp', ['code' => $user->fresh()->admin_otp_code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_refused_in_plain_words(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'That email or password is not right. Try again.']);
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_wrong_tries(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $try) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Too many tries. Please wait one minute, then try again.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/otp');
    }

    public function test_a_person_who_is_turned_off_cannot_log_in(): void
    {
        $user = User::factory()->turnedOff()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_person_who_is_turned_off_loses_access_at_once(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/admin/otp', ['code' => $user->fresh()->admin_otp_code]);
        $this->get('/admin')->assertOk();

        User::whereKey($user->id)->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertRedirect('/admin/login')->assertSessionHas('problem');
        $this->assertGuest();
    }

    public function test_code_expires_and_resend_replaces_it(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/otp');
        $old = $user->fresh()->admin_otp_code;
        $this->post('/admin/otp/resend')->assertSessionHasErrors('code');
        $this->travel(121)->seconds();
        $this->post('/admin/otp', ['code' => $old])->assertSessionHasErrors('code');
        $this->post('/admin/otp/resend')->assertRedirect('/admin/otp');
        $new = $user->fresh()->admin_otp_code;
        $this->assertNotSame($old, $new);
        $this->post('/admin/otp', ['code' => $old])->assertSessionHasErrors('code');
        $this->post('/admin/otp', ['code' => $new])->assertRedirect('/admin');
        $this->assertNull($user->fresh()->admin_otp_code);
        $this->post('/admin/otp', ['code' => $new])->assertRedirect('/admin');
    }

    public function test_three_wrong_codes_end_the_challenge(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password']);
        $code = $user->fresh()->admin_otp_code;
        $wrong = $code === '000000' ? '999999' : '000000';
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post('/admin/otp', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/admin/otp', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertNull($user->fresh()->admin_otp_hash);
    }

    public function test_disabled_admin_cannot_complete_a_pending_code(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/otp');
        $code = $user->fresh()->admin_otp_code;
        $user->forceFill(['is_active' => false])->save();

        $this->post('/admin/otp', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_local_login_uses_database_code_when_smtp_fails(): void
    {
        $user = User::factory()->superAdmin()->create();
        config(['mail.default' => 'smtp']);
        config(['admin.otp_database_preview' => true]);
        Mail::shouldReceive('to')->twice()->andThrow(new \RuntimeException('SMTP unavailable'));

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin/otp')
            ->assertSessionHas('good', 'Email delivery is unavailable. Use the code shown below.');
        $this->assertGuest();
        $code = $user->fresh()->admin_otp_code;
        $this->get('/admin/otp')->assertOk()->assertSee($code)->assertSee('Your local verification code');
        $this->travel(121)->seconds();
        $this->get('/admin/otp')->assertDontSee('Your local verification code');
        $this->post('/admin/otp/resend')->assertRedirect('/admin/otp');
        $code = $user->fresh()->admin_otp_code;
        $this->get('/admin/otp')->assertSee($code);
        $this->post('/admin/otp', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }
}
