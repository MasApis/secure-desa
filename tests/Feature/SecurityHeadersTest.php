<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Regresi Fase 4 untuk F-004: CSP harus enforce di luar local,
 * dan HSTS dikirim untuk request HTTPS.
 */
class SecurityHeadersTest extends TestCase
{
    public function test_csp_enforce_saat_vite_tidak_aktif(): void
    {
        $this->assertFileDoesNotExist(public_path('hot'));

        $response = $this->get('/login');

        $response->assertHeader('Content-Security-Policy');
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_dikirim_untuk_request_https(): void
    {
        $response = $this->get('https://localhost/login');

        $response->assertHeader('Strict-Transport-Security');
    }

    public function test_isolation_origin_dikirim(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }
}
