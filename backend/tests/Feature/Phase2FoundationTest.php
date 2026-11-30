<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_seed_and_verify_database_relations(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@hirely.local')->first();
        $this->assertNotNull($admin);

        // Check Job Openings
        $jobs = JobOpening::all();
        $this->assertGreaterThanOrEqual(5, $jobs->count());

        // Check Applications
        $applications = Application::with(['job', 'applicant', 'evaluations', 'statusHistories'])->get();
        $this->assertNotEmpty($applications);

        $firstApp = $applications->first();
        $this->assertNotNull($firstApp->job);
        $this->assertNotNull($firstApp->applicant);
        $this->assertNotEmpty($firstApp->statusHistories);
    }

    public function test_hr_can_login_with_valid_credentials(): void
    {
        $this->seed();

        $response = $this->postJson('/api/login', [
            'email' => 'admin@hirely.local',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                ],
            ]);
    }

    public function test_hr_cannot_login_with_invalid_credentials(): void
    {
        $this->seed();

        $response = $this->postJson('/api/login', [
            'email' => 'admin@hirely.local',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_unauthenticated_user_cannot_access_protected_endpoints(): void
    {
        $response = $this->getJson('/api/me');
        $response->assertStatus(401);

        $responsePing = $this->getJson('/api/hr/ping');
        $responsePing->assertStatus(401);
    }

    public function test_authenticated_user_can_access_me_and_logout(): void
    {
        $this->seed();

        // 1. Login
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@hirely.local',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.token');

        // 2. Akses me
        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me');

        $meResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'admin@hirely.local',
                ],
            ]);

        // 3. Logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Reset auth state in memory for subsequent request test
        $this->app['auth']->forgetGuards();

        // 4. Token sudah ter-revoke
        $afterLogoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me');

        $afterLogoutResponse->assertStatus(401);
    }
}
