<?php

namespace Tests\Feature;

use App\Enums\ParticipantStatus as Status;
use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use Database\Seeders\CampaignSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DancerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('dancer_photos');
        $this->seed(CampaignSeeder::class);
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
    }

    private function form(array $change = []): array
    {
        return [...[
            'type' => 'individual', 'display_name' => 'Maya Haddad', 'email' => 'maya@example.com',
            'bio' => 'I love to dance.', 'is_minor' => '0', 'consent' => '1',
        ], ...$change];
    }

    public function test_photo_access_follows_approval_and_staff_status(): void
    {
        $dancer = Participant::factory()->create(['status' => Status::Waiting, 'photo_path' => 'dancers/synthetic']);
        Storage::disk('dancer_photos')->put('dancers/synthetic-small.webp', 'synthetic image');
        $url = route('dancers.photo', [$dancer->id, 'small']);

        $this->get($url)->assertOk();
        auth()->logout();
        $this->get($url)->assertNotFound();

        $dancer->status = Status::Approved;
        $dancer->save();
        $this->get($url)->assertOk();

        $dancer->status = Status::Hidden;
        $dancer->save();
        $this->get($url)->assertNotFound();

        $dancer->status = Status::Declined;
        $dancer->save();
        $this->get($url)->assertNotFound();
    }

    public function test_an_admin_adds_a_dancer_who_is_live_at_once(): void
    {
        $this->get('/admin/dancers/create')->assertOk();
        $response = $this->post('/admin/dancers', $this->form(['photo' => UploadedFile::fake()->image('me.jpg', 900, 1600)]));

        $dancer = Participant::sole();
        $response->assertRedirect("/admin/dancers/{$dancer->id}");
        $this->assertSame(1, $dancer->number);
        $this->assertSame(Status::Approved, $dancer->status);
        $this->assertSame('admin', $dancer->source->value);
        $this->assertTrue($dancer->reviewer->is($this->admin));
        $this->assertNotNull($dancer->consent_at);
        $this->assertSame('added Maya Haddad (No. 1)', ActivityLog::sole()->sentence());

        foreach (['large' => 900, 'small' => 400] as $size => $pixels) {
            $file = Storage::disk('dancer_photos')->path("{$dancer->photo_path}-{$size}.webp");
            $this->assertSame([$pixels, $pixels, IMAGETYPE_WEBP], array_slice(getimagesize($file), 0, 3));
        }

        $this->post('/admin/dancers', $this->form(['email' => 'two@example.com']));
        $this->assertSame(2, Participant::latest('id')->first()->number);
    }

    public function test_team_and_child_details_are_needed_only_when_they_apply(): void
    {
        $this->post('/admin/dancers', $this->form(['type' => 'team']))->assertSessionHasErrors('captain_name');
        $this->post('/admin/dancers', $this->form(['is_minor' => '1']))->assertSessionHasErrors('guardian_name');

        $this->post('/admin/dancers', $this->form(['captain_name' => 'Old', 'guardian_name' => 'Old']))->assertSessionHasNoErrors();
        $dancer = Participant::sole();
        $this->assertNull($dancer->captain_name);
        $this->assertNull($dancer->guardian_name);

        $this->post('/admin/dancers', $this->form(['type' => 'team', 'captain_name' => 'Rami', 'is_minor' => '1', 'guardian_name' => 'Lina']))->assertSessionHasNoErrors();
        $this->assertSame(['Rami', 'Lina'], array_values(Participant::latest('id')->first()->only(['captain_name', 'guardian_name'])));
    }

    #[DataProvider('badForms')]
    public function test_mistakes_are_explained_and_nothing_is_saved(array $change, string $field, string $words): void
    {
        $this->post('/admin/dancers', $this->form($change))->assertSessionHasErrors([$field => $words]);
        $this->assertSame(0, Participant::count());
        $this->assertEmpty(Storage::disk('dancer_photos')->allFiles());
    }

    public static function badForms(): array
    {
        return [
            'no name' => [['display_name' => ''], 'display_name', 'Please type the name.'],
            'no consent' => [['consent' => null], 'consent', 'Please check this box. We need a yes before we can show a photo and a name.'],
            'bad email' => [['email' => 'maya'], 'email', 'Please type an email, like name@example.com'],
            'long bio' => [['bio' => str_repeat('a', 301)], 'bio', 'This is too long. Please use 300 letters or fewer.'],
            'not a photo' => [['photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], 'photo', 'Please choose a photo that is a JPG, PNG or WebP file.'],
            'code with a photo name' => [['photo' => UploadedFile::fake()->createWithContent('me.jpg', '<?php echo 1;')], 'photo', 'We could not use that photo. Please choose a different one.'],
        ];
    }

    public function test_photos_are_turned_the_right_way_and_hidden_data_is_removed(): void
    {
        // Left half red, right half blue, marked "turn 90 degrees right" with a secret inside.
        $image = imagecreatetruecolor(800, 800);
        imagefilledrectangle($image, 0, 0, 399, 799, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 400, 0, 799, 799, imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0II*\0\x08\0\0\0\x02\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\x0e\x01\x02\0\x10\0\0\0\x26\0\0\0\0\0\0\0SECRET-LOCATION\0";
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $this->post('/admin/dancers', $this->form(['photo' => UploadedFile::fake()->createWithContent('me.jpg', $jpeg)]))->assertSessionHasNoErrors();

        $file = Storage::disk('dancer_photos')->path(Participant::sole()->photo_path.'-large.webp');
        $this->assertStringNotContainsString('SECRET', file_get_contents($file));
        $saved = imagecreatefromwebp($file);
        $top = imagecolorsforindex($saved, imagecolorat($saved, 400, 100));
        $bottom = imagecolorsforindex($saved, imagecolorat($saved, 400, 700));
        $this->assertGreaterThan(200, $top['red']);
        $this->assertGreaterThan(200, $bottom['blue']);
    }

    public function test_editing_replaces_the_photo_and_removes_the_old_files(): void
    {
        $this->post('/admin/dancers', $this->form(['photo' => UploadedFile::fake()->image('a.jpg', 500, 500)]));
        $dancer = Participant::sole();
        $old = $dancer->photo_path;

        $this->get("/admin/dancers/{$dancer->id}/edit")->assertOk();
        $this->put("/admin/dancers/{$dancer->id}", $this->form(['display_name' => 'Maya H', 'photo' => UploadedFile::fake()->image('b.jpg', 500, 500)]))->assertSessionHasNoErrors();

        $dancer->refresh();
        $this->assertSame('Maya H', $dancer->display_name);
        $this->assertNotSame($old, $dancer->photo_path);
        $this->assertCount(2, Storage::disk('dancer_photos')->allFiles());

        // Without a new photo the old one stays. Number and status cannot be changed by the form.
        $this->put("/admin/dancers/{$dancer->id}", $this->form(['number' => 99, 'status' => 'hidden']))->assertSessionHasNoErrors();
        $this->assertSame([1, Status::Approved, $dancer->photo_path], [$dancer->fresh()->number, $dancer->fresh()->status, $dancer->fresh()->photo_path]);
    }

    public function test_approving_and_declining_opens_the_next_waiting_dancer(): void
    {
        [$one, $two, $three] = Participant::factory()->recycle(Campaign::current())->waiting()->count(3)->create();

        $this->get("/admin/dancers/{$one->id}")->assertOk()->assertSee('Approve')->assertSee('Decline');
        $this->post("/admin/dancers/{$one->id}/approve")->assertRedirect("/admin/dancers/{$two->id}");
        $this->post("/admin/dancers/{$two->id}/decline", ['reason' => 'Not a real name'])->assertRedirect("/admin/dancers/{$three->id}");
        $this->post("/admin/dancers/{$three->id}/approve")->assertRedirect("/admin/dancers/{$three->id}");

        $this->assertSame(Status::Approved, $one->fresh()->status);
        $this->assertSame(Status::Declined, $two->fresh()->status);
        $this->assertSame('Not a real name', $two->fresh()->decline_reason);
        $this->assertSame(2, Participant::live()->count());
    }

    public function test_hide_and_show_again(): void
    {
        $dancer = Participant::factory()->create();

        $this->post("/admin/dancers/{$dancer->id}/hide")->assertSessionHas('good');
        $this->assertSame(Status::Hidden, $dancer->fresh()->status);

        $this->post("/admin/dancers/{$dancer->id}/approve")->assertSessionHas('good');
        $this->assertSame(Status::Approved, $dancer->fresh()->status);
        $this->assertStringContainsString('again', ActivityLog::latest('id')->first()->sentence());
    }

    public function test_a_second_decision_on_the_same_dancer_is_stopped(): void
    {
        $dancer = Participant::factory()->waiting()->create();
        $this->post("/admin/dancers/{$dancer->id}/approve");

        $this->post("/admin/dancers/{$dancer->id}/decline")->assertSessionHas('problem');
        $this->assertSame(Status::Approved, $dancer->fresh()->status);
        $this->assertSame(1, ActivityLog::count());
    }

    public function test_the_list_can_be_searched_and_filtered(): void
    {
        $campaign = Campaign::current();
        $maya = Participant::factory()->for($campaign)->create(['display_name' => 'Maya Haddad']);
        Participant::factory()->for($campaign)->waiting()->create(['display_name' => 'Zed_100%']);

        $this->get('/admin/dancers')->assertOk()->assertSeeInOrder(['Zed_100%', 'Maya Haddad']);
        $this->get('/admin/dancers?find=maya')->assertSee('Maya Haddad')->assertDontSee('Zed_100%');
        $this->get("/admin/dancers?find={$maya->number}")->assertSee('Maya Haddad');
        $this->get('/admin/dancers?find=%25')->assertSee('Zed_100%')->assertDontSee('Maya Haddad');
        $this->get('/admin/dancers?show=waiting')->assertSee('Zed_100%')->assertDontSee('Maya Haddad');
        $this->get('/admin/dancers?find=nobody')->assertSee('We did not find');
        $this->get('/admin/dancers?show=nonsense&find[]=x')->assertOk();
    }

    public function test_names_cannot_run_code_on_the_page(): void
    {
        $dancer = Participant::factory()->create(['display_name' => '<script>alert(1)</script>']);

        foreach (['/admin/dancers', "/admin/dancers/{$dancer->id}", "/admin/dancers/{$dancer->id}/edit"] as $page) {
            $this->get($page)->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        }
    }

    public function test_long_lists_have_pages(): void
    {
        Participant::factory()->recycle(Campaign::current())->count(21)->create();

        $this->get('/admin/dancers')->assertSee('Page 1 of 2')->assertSee('Next');
        $this->get('/admin/dancers?page=2')->assertSee('Page 2 of 2');
    }
}
