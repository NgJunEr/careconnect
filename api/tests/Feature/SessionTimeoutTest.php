<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        return Patient::create([
            'name' => 'Maya Lin',
            'email' => 'maya@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ])->createToken('mobile')->plainTextToken;
    }

    public function test_an_app_token_works_within_its_lifetime(): void
    {
        $token = $this->token();

        $this->travel(59)->minutes();

        $this->withToken($token)->getJson('/api/v1/Patient/me')->assertOk();
    }

    public function test_an_app_token_stops_working_after_an_hour(): void
    {
        $token = $this->token();

        $this->travel(61)->minutes();

        $this->withToken($token)->getJson('/api/v1/Patient/me')->assertUnauthorized();
    }

    public function test_staff_sessions_end_after_at_most_fifteen_idle_minutes(): void
    {
        $this->assertLessThanOrEqual(15, config('session.lifetime'));
    }
}