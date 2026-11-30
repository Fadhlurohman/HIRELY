<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase8SecurityAndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@hirely.local')->first();
        $this->token = $this->admin->createToken('qa_test_token')->plainTextToken;
    }

    /**
     * Master Plan 11: Skenario End-to-End HR & Pelamar Lengkap
     */
    public function test_end_to_end_recruitment_lifecycle(): void
    {
        Storage::fake('local');

        // 1. HR Login
        $loginRes = $this->postJson('/api/login', [
            'email' => 'admin@hirely.local',
            'password' => 'password123',
        ]);
        $loginRes->assertStatus(200);
        $token = $loginRes->json('data.token');

        // 2. HR membuat lowongan Draft (belum tampil di publik)
        $draftRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/jobs', [
                'title' => 'DevOps Engineer QA Test',
                'department' => 'Infrastructure',
                'location' => 'Jakarta (Remote)',
                'employment_type' => 'Full-time',
                'description' => 'Mengelola infrastruktur cloud dan CI/CD.',
                'deadline' => now()->addDays(14)->toDateString(),
                'status' => 'draft',
            ]);
        $draftRes->assertStatus(201);
        $jobId = $draftRes->json('data.id');

        // Pastikan lowongan Draft tidak tampil di endpoint publik
        $this->getJson("/api/public/jobs/{$jobId}")->assertStatus(404);

        // 3. HR menerbitkan lowongan ke Published
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/jobs/{$jobId}/status", ['status' => 'published'])
            ->assertStatus(200);

        // 4. Lowongan kini tampil di endpoint publik
        $this->getJson("/api/public/jobs/{$jobId}")
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'DevOps Engineer QA Test');

        // 5. Pelamar mengirimkan lamaran + CV PDF
        $pdf = UploadedFile::fake()->create('devops_cv.pdf', 1024, 'application/pdf');
        $applyRes = $this->postJson("/api/public/jobs/{$jobId}/applications", [
            'full_name' => 'Andi Wijaya',
            'email' => 'andi.wijaya@example.com',
            'phone' => '081299887766',
            'cover_message' => 'Berpengalaman mengelola Kubernetes & Docker.',
            'cv' => $pdf,
            'consent' => true,
        ]);
        $applyRes->assertStatus(201);
        $applicationId = $applyRes->json('data.application_id');

        // 6. HR melihat kandidat & mengunduh CV secara terproteksi
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/applications/{$applicationId}")
            ->assertStatus(200)
            ->assertJsonPath('data.applicant.full_name', 'Andi Wijaya');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->get("/api/applications/{$applicationId}/cv")
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        // 7. HR mengubah status: applied -> screening -> interview -> hired + tambah catatan evaluasi
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/applications/{$applicationId}/status", ['status' => 'screening'])
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/applications/{$applicationId}/evaluations", [
                'note' => 'Pengalaman CI/CD sangat relevan.',
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/applications/{$applicationId}/status", ['status' => 'interview'])
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/applications/{$applicationId}/status", ['status' => 'hired'])
            ->assertStatus(200);

        // 8. Verifikasi seluruh histori perubahan tercatat (applied, screening, interview, hired = 4 entri)
        $detailRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/applications/{$applicationId}");

        $detailRes->assertStatus(200)
            ->assertJsonPath('data.status', 'hired');
        $this->assertCount(4, $detailRes->json('data.status_histories'));
        $this->assertCount(1, $detailRes->json('data.evaluations'));
    }

    /**
     * Master Plan 8 & 11: Pengujian Keamanan & Validasi Batas
     */
    public function test_security_sort_whitelist_and_oversized_file_and_expired_deadline(): void
    {
        Storage::fake('local');

        // 1. Uji parameter sort_by berbahaya tidak menyebabkan 500 error
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/jobs?sort_by=invalid_col;DROP TABLE users;--&sort_order=invalid')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/applications?sort_by=1=1&sort_order=bad')
            ->assertStatus(200);

        // 2. Uji upload file melebihi batas 5MB (>5120 KB) ditolak
        $publishedJob = JobOpening::where('status', 'published')->first();
        $oversizedPdf = UploadedFile::fake()->create('huge_cv.pdf', 6000, 'application/pdf');

        $this->postJson("/api/public/jobs/{$publishedJob->id}/applications", [
            'full_name' => 'Pelamar File Besar',
            'email' => 'bigfile@example.com',
            'phone' => '08123456000',
            'cv' => $oversizedPdf,
            'consent' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['cv']);

        // 3. Uji lowongan yang sudah melewati batas deadline ditolak di publik
        $expiredJob = JobOpening::create([
            'title' => 'Expired Role',
            'description' => 'Role sudah lewat deadline.',
            'deadline' => now()->subDays(2)->toDateString(),
            'status' => 'published',
            'created_by' => $this->admin->id,
        ]);

        $this->getJson("/api/public/jobs/{$expiredJob->id}")->assertStatus(404);

        $validPdf = UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf');
        $this->postJson("/api/public/jobs/{$expiredJob->id}/applications", [
            'full_name' => 'Pelamar Terlambat',
            'email' => 'late@example.com',
            'phone' => '08123456111',
            'cv' => $validPdf,
            'consent' => true,
        ])->assertStatus(422);
    }

    public function test_all_internal_hr_endpoints_reject_unauthenticated_requests(): void
    {
        $this->getJson('/api/jobs')->assertStatus(401);
        $this->postJson('/api/jobs', [])->assertStatus(401);
        $this->getJson('/api/applications')->assertStatus(401);
        $this->getJson('/api/pipeline')->assertStatus(401);
        $this->getJson('/api/dashboard/summary')->assertStatus(401);
        $this->getJson('/api/dashboard/application-trends')->assertStatus(401);
        $this->getJson('/api/dashboard/recent-applications')->assertStatus(401);
        $this->postJson('/api/applications/1/evaluations', [])->assertStatus(401);
    }
}
