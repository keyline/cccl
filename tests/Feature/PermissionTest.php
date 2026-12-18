<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_visitors_are_sent_to_log_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/admins')->assertRedirect('/admin/login');
    }

    public function test_an_admin_cannot_open_super_admin_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertDontSee('/admin/admins');
        $this->get('/admin/admins')->assertForbidden();
    }

    public function test_a_super_admin_can_open_super_admin_pages(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin')->assertOk()->assertSee('/admin/admins');
        $this->get('/admin/admins')->assertOk();
    }

    /** Fails if someone adds an admin page and forgets to protect it. */
    public function test_every_admin_page_is_protected(): void
    {
        $open = ['admin/login', 'admin/otp', 'admin/otp/resend', 'admin/forgot-password', 'admin/reset-password', 'admin/set-password'];

        foreach (Route::getRoutes() as $route) {
            $uri = str_replace('/{token}', '', $route->uri());

            if (! str_starts_with($uri, 'admin') || in_array($uri, $open, true)) {
                if (in_array($uri, ['admin/otp', 'admin/otp/resend'], true)) {
                    $this->assertContains('guest', $route->gatherMiddleware(), "/{$uri} must be guest-only.");
                }
                continue;
            }

            $this->assertContains('staff', $route->gatherMiddleware(), "/{$uri} is not protected.");
        }
    }

    public function test_role_and_access_cannot_come_from_form_data(): void
    {
        $this->assertFalse((new User)->isFillable('role'));
        $this->assertFalse((new User)->isFillable('is_active'));
    }

    public function test_admin_pages_are_not_kept_by_the_browser(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertStringContainsString('no-store', $this->get('/admin')->headers->get('Cache-Control'));
    }
}
