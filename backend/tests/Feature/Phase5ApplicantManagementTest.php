<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5ApplicantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@hirely.local')->first();
        $this->token = $this->admin->createToken('test_hr_token')->plainTextToken;
    }

    public function test_hr_can_list_applicants_with_search_and_filters(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/applications?status=screening');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $applications = $response->json('data.data');
        $this->assertNotEmpty($applications);

        foreach ($applications as $app) {
            $this->assertEquals('screening', $app['status']);
            $this->assertArrayHasKey('applicant', $app);
            $this->assertArrayHasKey('job', $app);
        }
    }

    public function test_hr_can_view_candidate_detail_with_history(): void
    {
        $application = Application::first();
        $this->assertNotNull($application);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/applications/{$application->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $application->id,
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'applicant' => ['id', 'full_name', 'email'],
                    'job' => ['id', 'title'],
                    'status_histories',
                ],
            ]);
    }

    public function test_unauthenticated_cannot_access_applications_or_download_cv(): void
    {
        $application = Application::first();

        // 1. List
        $this->getJson('/api/applications')->assertStatus(401);

        // 2. Detail
        $this->getJson("/api/applications/{$application->id}")->assertStatus(401);

        // 3. Download CV
        $this->getJson("/api/applications/{$application->id}/cv")->assertStatus(401);
    }

    public function test_hr_can_download_cv_through_protected_endpoint(): void
    {
        Storage::fake('local');

        $application = Application::first();
        $filePath = 'resumes/test_secure_cv.pdf';
        Storage::disk('local')->put($filePath, '%PDF-1.4 sample secure CV content');

        $application->update(['cv_path' => $filePath]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->get("/api/applications/{$application->id}/cv");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
