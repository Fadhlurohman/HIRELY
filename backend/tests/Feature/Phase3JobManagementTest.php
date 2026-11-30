<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3JobManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@hirely.local')->first();
        $this->token = $this->admin->createToken('test_token')->plainTextToken;
    }

    public function test_hr_can_list_jobs_with_pagination_and_filters(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/jobs?status=published');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'data',
                    'current_page',
                    'total',
                ],
            ]);

        $jobs = $response->json('data.data');
        foreach ($jobs as $job) {
            $this->assertEquals('published', $job['status']);
        }
    }

    public function test_hr_can_create_a_job_with_validation(): void
    {
        // 1. Gagal jika field wajib kosong
        $failResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/jobs', [
                'title' => '',
            ]);
        $failResponse->assertStatus(422);

        // 2. Berhasil jika data valid
        $successResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/jobs', [
                'title' => 'QA Automation Engineer',
                'department' => 'Quality Assurance',
                'location' => 'Jakarta (Remote)',
                'employment_type' => 'Full-time',
                'description' => 'Bertanggung jawab melakukan otomatisasi testing sistem.',
                'responsibilities' => 'Menulis test case dan integration test.',
                'qualifications' => 'Paham Cypress / Playwright dan API testing.',
                'deadline' => now()->addDays(25)->toDateString(),
                'status' => 'published',
            ]);

        $successResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'QA Automation Engineer',
                    'status' => 'published',
                ],
            ]);

        $this->assertDatabaseHas('job_openings', [
            'title' => 'QA Automation Engineer',
            'department' => 'Quality Assurance',
        ]);
    }

    public function test_hr_can_show_and_update_job(): void
    {
        $job = JobOpening::first();

        // Show
        $showResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/jobs/{$job->id}");
        $showResponse->assertStatus(200)
            ->assertJsonPath('data.id', $job->id);

        // Update
        $updateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/jobs/{$job->id}", [
                'title' => 'Senior Frontend Developer Updated',
                'status' => 'closed',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.title', 'Senior Frontend Developer Updated')
            ->assertJsonPath('data.status', 'closed');

        $this->assertDatabaseHas('job_openings', [
            'id' => $job->id,
            'title' => 'Senior Frontend Developer Updated',
            'status' => 'closed',
        ]);
    }

    public function test_hr_can_patch_job_status(): void
    {
        $job = JobOpening::first();

        $patchResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->patchJson("/api/jobs/{$job->id}/status", [
                'status' => 'draft',
            ]);

        $patchResponse->assertStatus(200)
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseHas('job_openings', [
            'id' => $job->id,
            'status' => 'draft',
        ]);
    }

    public function test_cannot_delete_job_with_active_applications(): void
    {
        // Cari job yang sudah memiliki application di database seeder
        $jobWithApps = JobOpening::has('applications')->first();
        $this->assertNotNull($jobWithApps);

        $deleteResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/jobs/{$jobWithApps->id}");

        $deleteResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseHas('job_openings', [
            'id' => $jobWithApps->id,
        ]);
    }
}
