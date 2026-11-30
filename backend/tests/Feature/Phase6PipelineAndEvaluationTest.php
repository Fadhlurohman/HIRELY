<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6PipelineAndEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@hirely.local')->first();
        $this->token = $this->admin->createToken('pipeline_test_token')->plainTextToken;
    }

    public function test_hr_can_get_pipeline_grouped_stages(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/pipeline');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'stages' => [
                        'applied',
                        'screening',
                        'interview',
                        'hired',
                        'rejected',
                    ],
                    'counts' => [
                        'applied',
                        'screening',
                        'interview',
                        'hired',
                        'rejected',
                        'total',
                    ],
                ],
            ]);
    }

    public function test_hr_can_transition_candidate_status_and_logs_history(): void
    {
        $application = Application::where('status', 'applied')->first();
        $this->assertNotNull($application);

        // Ubah dari applied ke screening
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->patchJson("/api/applications/{$application->id}/status", [
                'status' => 'screening',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'screening');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'screening',
        ]);

        // Verifikasi log riwayat
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'user_id' => $this->admin->id,
            'old_status' => 'applied',
            'new_status' => 'screening',
        ]);
    }

    public function test_cannot_transition_to_invalid_status(): void
    {
        $application = Application::first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->patchJson("/api/applications/{$application->id}/status", [
                'status' => 'unknown_stage',
            ]);

        $response->assertStatus(422);
    }

    public function test_hr_can_add_list_and_delete_evaluation_notes(): void
    {
        $application = Application::first();

        // 1. Tambah catatan evaluasi
        $addResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/applications/{$application->id}/evaluations", [
                'note' => 'Kandidat sangat mahir dalam arsitektur sistem dan komunikasi.',
            ]);

        $addResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'note' => 'Kandidat sangat mahir dalam arsitektur sistem dan komunikasi.',
                    'user_id' => $this->admin->id,
                ],
            ]);

        $evalId = $addResponse->json('data.id');

        // 2. Ambil daftar catatan evaluasi
        $listResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/applications/{$application->id}/evaluations");

        $listResponse->assertStatus(200)
            ->assertJsonFragment(['note' => 'Kandidat sangat mahir dalam arsitektur sistem dan komunikasi.']);

        // 3. Hapus catatan evaluasi
        $deleteResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/evaluations/{$evalId}");

        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('evaluations', [
            'id' => $evalId,
        ]);
    }
}
