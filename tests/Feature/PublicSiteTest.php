<?php

namespace Tests\Feature;

use App\Actions\ReviewDancer;
use App\Enums\ParticipantStatus;
use App\Enums\ParticipantType;
use App\Http\Controllers\Public\LandingController;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\DancerDeclined;
use App\Notifications\DancerIsLive;
use App\Notifications\DancerSignedUp;
use App\Notifications\DancerToCheck;
use App\Notifications\FundraiserAlert;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('public');
        Notification::fake();

        $this->campaign = Campaign::current();
        $this->campaign->update(['registration_open' => true]);
    }

    private function form(array $changes = []): array
    {
        return [
            'type' => 'individual',
            'display_name' => 'Maya Haddad',
            'email' => 'maya@example.com',
            'bio' => 'I love dabke.',
            'is_minor' => '0',
            'consent' => '1',
            'photo' => UploadedFile::fake()->image('me.jpg', 900, 900),
            ...$changes,
        ];
    }

    private function dancer(ParticipantStatus $status, array $details = []): Participant
    {
        return Participant::factory()->for($this->campaign)->create(['status' => $status, ...$details]);
    }

    public function test_the_landing_page_shows_the_event_and_the_register_button(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSee('Register now')
            ->assertSee('Sunday, January 31, 2027')
            ->assertSee($this->campaign->venue_address)
            ->assertSee('These details are not final yet')
            ->assertDontSee('tax-deductible');

        $this->campaign->update(['details_final' => true]);
        $this->get(route('landing'))->assertDontSee('These details are not final yet');
    }

    public function test_the_second_look_shows_the_same_facts(): void
    {
        $dancer = $this->dancer(ParticipantStatus::Approved, ['display_name' => 'Maya']);
        $page = fn () => app(LandingController::class)->lookTwo()->render();

        foreach (['Register now', 'Sunday, January 31, 2027', e($this->campaign->venue_address), 'These details are not final yet', $dancer->publicUrl()] as $words) {
            $this->assertStringContainsString($words, $page());
        }

        $this->campaign->update(['registration_open' => false]);
        $this->assertStringNotContainsString('Register now', $page());
    }

    public function test_the_third_look_uses_the_same_event_and_dancer_data(): void
    {
        config(['donations.enabled' => false]);
        $dancer = $this->dancer(ParticipantStatus::Approved, ['display_name' => 'Maya']);
        $page = fn () => app(LandingController::class)->lookThree()->render();

        foreach (['Register now', 'Sunday, January 31, 2027', e($this->campaign->venue_address), 'These details are not final yet', $dancer->publicUrl(), 'Good to know', 'aria-controls="l3-menu"', 'Donating opens soon'] as $words) {
            $this->assertStringContainsString($words, $page());
        }

        $this->campaign->update(['registration_open' => false]);
        $this->assertStringNotContainsString('Register now', $page());
    }

    public function test_the_third_look_places_the_photo_in_for_and_shows_the_live_countdown(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-19 12:00:00', 'America/New_York'));

        $page = app(LandingController::class)->lookThree()->render();

        $this->assertStringContainsString('data-l3-photo-origin', $page);
        $this->assertStringContainsString('<strong>43</strong>', $page);
        $this->assertStringContainsString('days to go', $page);

        $this->travelBack();
    }

    public function test_one_dancer_can_register_and_waits_for_a_check(): void
    {
        $staff = User::factory()->create(['last_login_at' => now()]);

        $this->post(route('sign-up.store'), $this->form())->assertRedirect(route('sign-up.done'));

        $dancer = Participant::sole();
        $this->assertSame(ParticipantStatus::Waiting, $dancer->status);
        $this->assertSame(ParticipantType::Individual, $dancer->type);
        $this->assertNotNull($dancer->photo_path);

        $this->get(route('sign-up.done'))->assertOk()->assertSee('We got it!')->assertSee('maya@example.com');
        $this->get(route('landing'))->assertDontSee('Maya Haddad');
        $this->get($dancer->publicUrl())->assertNotFound();

        Notification::assertSentTo($dancer, DancerSignedUp::class);
        Notification::assertSentTo($staff, DancerToCheck::class);
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert) =>
            $alert->subject === 'New dancer or team registered'
            && ! str_contains(implode(' ', $alert->lines), 'maya@example.com'));
    }

    public function test_a_team_needs_a_captain(): void
    {
        $team = ['type' => 'team', 'display_name' => 'Cedar Steps'];

        $this->post(route('sign-up.store'), $this->form($team))->assertSessionHasErrors('captain_name');
        $this->post(route('sign-up.store'), $this->form([...$team, 'captain_name' => 'Rita']))->assertRedirect(route('sign-up.done'));

        $this->assertTrue(Participant::sole()->isTeam());
        $this->assertSame('Rita', Participant::sole()->captain_name);
    }

    public function test_the_form_asks_for_everything_it_needs(): void
    {
        $this->post(route('sign-up.store'), $this->form(['photo' => null, 'consent' => null, 'is_minor' => '1']))
            ->assertSessionHasErrors(['photo', 'consent', 'guardian_name']);

        $this->assertSame(0, Participant::count());
    }

    public function test_visitors_cannot_approve_themselves(): void
    {
        $this->post(route('sign-up.store'), $this->form(['status' => 'approved', 'number' => 999]));

        $this->assertSame(ParticipantStatus::Waiting, Participant::sole()->status);
        $this->assertNotSame(999, Participant::sole()->number);
    }

    public function test_spam_is_dropped_quietly(): void
    {
        $this->post(route('sign-up.store'), $this->form(['website' => 'http://spam.test']))->assertRedirect(route('landing'));

        $this->assertSame(0, Participant::count());
        Notification::assertNothingSent();
    }

    public function test_nobody_can_register_when_it_is_closed(): void
    {
        $this->campaign->update(['registration_open' => false]);

        $this->get(route('landing'))->assertDontSee('Register now')->assertSee('Registration is not open right now');
        $this->get(route('sign-up'))->assertSee('Registration is not open right now');
        $this->post(route('sign-up.store'), $this->form())->assertRedirect(route('sign-up'));

        $this->assertSame(0, Participant::count());
    }

    public function test_only_approved_dancers_have_a_public_page(): void
    {
        foreach (ParticipantStatus::cases() as $status) {
            $dancer = $this->dancer($status);

            $this->get($dancer->publicUrl())->assertStatus($status === ParticipantStatus::Approved ? 200 : 404);
        }
    }

    public function test_the_public_page_keeps_private_details_private(): void
    {
        $dancer = $this->dancer(ParticipantStatus::Approved, [
            'type' => ParticipantType::Team, 'display_name' => 'Public Team', 'captain_name' => 'Secret Captain', 'guardian_name' => 'Secret Parent', 'is_minor' => true, 'email' => 'secret@example.com',
        ]);

        foreach ([$dancer->publicUrl(), route('landing')] as $page) {
            $this->get($page)->assertOk()->assertSee($dancer->display_name, false)
                ->assertDontSee('Secret Captain')->assertDontSee('Secret Parent')->assertDontSee('secret@example.com');
        }
    }

    public function test_an_old_or_short_address_goes_to_the_right_page(): void
    {
        $dancer = $this->dancer(ParticipantStatus::Approved);

        $this->get(route('dancers.show', $dancer->number))->assertRedirect($dancer->publicUrl());
        $this->get(route('dancers.show', 'nobody'))->assertNotFound();
    }

    public function test_the_dancer_gets_an_email_after_the_check(): void
    {
        $staff = User::factory()->create();
        [$yes, $no] = [$this->dancer(ParticipantStatus::Waiting), $this->dancer(ParticipantStatus::Waiting)];

        app(ReviewDancer::class)->handle($yes, ParticipantStatus::Approved, $staff);
        app(ReviewDancer::class)->handle($no, ParticipantStatus::Declined, $staff, 'A private reason');

        Notification::assertSentTo($yes, DancerIsLive::class, fn ($mail) => str_contains($mail->toMail($yes)->render(), $yes->publicUrl()));
        Notification::assertSentTo($no, DancerDeclined::class, fn ($mail) => ! str_contains($mail->toMail($no)->render(), 'A private reason'));
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert) => $alert->subject === 'Dancer or team approved');
    }
}
