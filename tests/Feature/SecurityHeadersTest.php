<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_public_pages_send_security_headers(): void
    {
        $response = $this->get('/admin/login')->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $response->headers->get('Content-Security-Policy'));
        $this->assertMatchesRegularExpression("/script-src 'self' 'unsafe-eval' 'nonce-[^']+'/", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("script-src 'self' 'unsafe-eval'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("img-src 'self' data: blob:", $response->headers->get('Content-Security-Policy'));
    }

    public function test_admin_login_cannot_be_cached(): void
    {
        $response = $this->get('/admin/login')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
