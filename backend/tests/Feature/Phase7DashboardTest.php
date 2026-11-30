<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@hirely.local')->first();
        $this->token = $this->admin->createToken('dashboard_test_token')->plainTextToken;
    }

    public function test_dashboard_endpoints_require_authentication(): void
    {
        $this->getJson('/api/dashboard/summary')->assertStatus(401);
        $this->getJson('/api/dashboard/application-trends')->assertStatus(401);
        $this->getJson('/api/dashboard/recent-applications')->assertStatus(401);
    }

    public function test_dashboard_summary_matches_actual_database_counts(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/dashboard/summary');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.jobs.active', JobOpening::where('status', 'published')->count())
            ->assertJsonPath('data.jobs.draft', JobOpening::where('status', 'draft')->count())
            ->assertJsonPath('data.jobs.closed', JobOpening::where('status', 'closed')->count())
            ->assertJsonPath('data.applications.total', Application::count())
            ->assertJsonPath('data.applications.applied', Application::where('status', 'applied')->count())
            ->assertJsonPath('data.applications.in_progress', Application::whereIn('status', ['screening', 'interview'])->count())
            ->assertJsonPath('data.applications.hired', Application::where('status', 'hired')->count())
            ->assertJsonPath('data.applications.rejected', Application::where('status', 'rejected')->count());
    }

    public function test_dashboard_application_trends_returns_requested_period(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/dashboard/application-trends?days=7');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'days' => 7,
                ],
            ]);

        $this->assertCount(7, $response->json('data.labels'));
        $this->assertCount(7, $response->json('data.values'));
    }

    public function test_dashboard_recent_applications_returns_latest_items(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/dashboard/recent-applications?limit=3');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $items = $response->json('data');
        $this->assertLessThanOrEqual(3, count($items));
        $this->assertNotEmpty($items);
        $this->assertArrayHasKey('applicant', $items[0]);
        $this->assertArrayHasKey('job', $items[0]);
    }
}
