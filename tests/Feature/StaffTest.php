<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\SetPasswordLink;
use App\Notifications\FundraiserAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->super = User::factory()->superAdmin()->create(['last_login_at' => now()]);
        $this->actingAs($this->super);
    }

    public function test_a_super_admin_invites_an_admin(): void
    {
        $this->get('/admin/admins/invite')->assertOk();
        $this->post('/admin/admins', ['name' => 'Rana', 'email' => ' Rana@Example.com ', 'role' => 'super_admin'])->assertRedirect('/admin/admins');

        $rana = User::firstWhere('email', 'rana@example.com');
        $this->assertFalse($rana->isSuperAdmin());
        $this->assertTrue($rana->is_active);
        Notification::assertSentTo($rana, SetPasswordLink::class);
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert, $channels, $recipient) =>
            $recipient->routes['mail'] === 'dancefundraise@gmail.com'
            && $alert->subject === 'New fundraiser admin invited');
        $this->get('/admin/admins')->assertSee('No password yet')->assertSee('Send a new link');

        $this->post('/admin/admins', ['name' => 'Rana', 'email' => 'RANA@example.com'])
            ->assertSessionHasErrors(['email' => 'Someone already has a login with this email.']);
    }

    public function test_a_new_link_stops_the_old_one(): void
    {
        $this->post('/admin/admins', ['name' => 'Rana', 'email' => 'rana@example.com']);
        $rana = User::firstWhere('email', 'rana@example.com');
        $this->post("/admin/admins/{$rana->id}/link")->assertSessionHas('good');

        $tokens = Notification::sent($rana, SetPasswordLink::class)
            ->map(fn ($mail) => basename(parse_url($mail->toMail($rana)->actionUrl, PHP_URL_PATH)));
        $form = fn ($token) => ['token' => $token, 'email' => $rana->email, 'password' => 'three happy words', 'password_confirmation' => 'three happy words'];

        $this->post('/admin/set-password', $form($tokens[0]))->assertSessionHasErrors('password');
        $this->post('/admin/set-password', $form($tokens[1]))->assertSessionHasNoErrors();
    }

    public function test_links_are_only_for_people_who_have_not_started(): void
    {
        $person = User::factory()->create(['last_login_at' => now()]);

        $this->post("/admin/admins/{$person->id}/link")->assertSessionHas('problem');
        Notification::assertNothingSent();
    }

    public function test_turn_off_and_on(): void
    {
        $person = User::factory()->create(['name' => 'Ana']);

        $this->post("/admin/admins/{$person->id}/off")->assertSessionHas('good');
        $this->assertFalse($person->fresh()->is_active);
        $this->post("/admin/admins/{$person->id}/on")->assertSessionHas('good');
        $this->assertTrue($person->fresh()->is_active);

        $this->assertSame(['turned off the login of Ana', 'turned on the login of Ana'], ActivityLog::all()->map->sentence()->all());
    }

    public function test_a_super_admin_cannot_turn_off_their_own_login(): void
    {
        $this->post("/admin/admins/{$this->super->id}/off")->assertSessionHas('problem');
        $this->assertTrue($this->super->fresh()->is_active);

        User::factory()->superAdmin()->create();
        $this->post("/admin/admins/{$this->super->id}/off")->assertSessionHas('problem');
        $this->assertTrue($this->super->fresh()->is_active);
    }

    public function test_admins_cannot_use_any_super_admin_action(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get('/admin/admins/invite')->assertForbidden();
        $this->post('/admin/admins', ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->post("/admin/admins/{$this->super->id}/off")->assertForbidden();
        $this->post("/admin/admins/{$admin->id}/on")->assertForbidden();
        $this->post("/admin/admins/{$admin->id}/link")->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->put('/admin/settings')->assertForbidden();
        $this->post('/admin/settings/donations_open/on')->assertForbidden();
        $this->get('/admin/activity')->assertForbidden();
    }
}
