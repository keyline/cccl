<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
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
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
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
        $this->get('/admin')->assertOk();

        User::whereKey($user->id)->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertRedirect('/admin/login')->assertSessionHas('problem');
        $this->assertGuest();
    }
}
