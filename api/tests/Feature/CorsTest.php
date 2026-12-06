<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    private function preflight(string $origin)
    {
        return $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
    }

    public function test_local_web_app_origin_is_allowed(): void
    {
        $this->preflight('http://localhost:54093')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:54093');
    }

    public function test_other_origins_are_not_allowed(): void
    {
        $this->preflight('https://evil.example')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}