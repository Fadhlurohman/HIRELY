<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\JobOpening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4PublicApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    public function test_public_can_only_see_published_active_jobs(): void
    {
        $response = $this->getJson('/api/public/jobs');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $jobs = $response->json('data.data');
        $this->assertNotEmpty($jobs);

        foreach ($jobs as $job) {
            $this->assertEquals('published', $job['status']);
        }
    }

    public function test_candidate_can_submit_valid_application_with_pdf_cv(): void
    {
        $job = JobOpening::where('status', 'published')->first();
        $this->assertNotNull($job);

        $fakePdf = UploadedFile::fake()->create('my_resume.pdf', 500, 'application/pdf');

        $response = $this->postJson("/api/public/jobs/{$job->id}/applications", [
            'full_name' => 'Kandidat Baru Sukses',
            'email' => 'kandidat.sukses@example.com',
            'phone' => '081234567899',
            'cover_message' => 'Salam tim rekruter, berikut CV lengkap saya.',
            'cv' => $fakePdf,
            'consent' => true,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonPath('data.applicant_email', 'kandidat.sukses@example.com');

        // Verifikasi di database
        $this->assertDatabaseHas('applicants', [
            'email' => 'kandidat.sukses@example.com',
            'full_name' => 'Kandidat Baru Sukses',
        ]);

        $applicant = Applicant::where('email', 'kandidat.sukses@example.com')->first();
        $this->assertDatabaseHas('applications', [
            'job_id' => $job->id,
            'applicant_id' => $applicant->id,
            'status' => 'applied',
        ]);

        // Verifikasi log riwayat status terbuat
        $this->assertDatabaseHas('application_status_histories', [
            'new_status' => 'applied',
        ]);
    }

    public function test_duplicate_application_is_strictly_rejected(): void
    {
        $job = JobOpening::where('status', 'published')->first();
        $fakePdf = UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf');

        // Lamaran pertama
        $this->postJson("/api/public/jobs/{$job->id}/applications", [
            'full_name' => 'Calon Duplikat',
            'email' => 'duplikat@example.com',
            'phone' => '08111111111',
            'cv' => $fakePdf,
            'consent' => true,
        ])->assertStatus(201);

        // Percobaan lamaran kedua dengan email sama untuk posisi sama
        $duplicateResponse = $this->postJson("/api/public/jobs/{$job->id}/applications", [
            'full_name' => 'Calon Duplikat',
            'email' => 'duplikat@example.com',
            'phone' => '08111111111',
            'cv' => $fakePdf,
            'consent' => true,
        ]);

        $duplicateResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_cannot_apply_with_invalid_file_or_missing_consent(): void
    {
        $job = JobOpening::where('status', 'published')->first();

        // Bukan PDF (misal file .txt)
        $invalidFile = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

        $response = $this->postJson("/api/public/jobs/{$job->id}/applications", [
            'full_name' => 'Tester Gagal',
            'email' => 'gagal@example.com',
            'phone' => '08111222333',
            'cv' => $invalidFile,
            'consent' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cv']);

        // Tanpa persetujuan consent
        $fakePdf = UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf');
        $noConsentResponse = $this->postJson("/api/public/jobs/{$job->id}/applications", [
            'full_name' => 'Tester Gagal Consent',
            'email' => 'noconsent@example.com',
            'phone' => '08111222333',
            'cv' => $fakePdf,
            'consent' => false,
        ]);

        $noConsentResponse->assertStatus(422)
            ->assertJsonValidationErrors(['consent']);
    }

    public function test_cannot_apply_to_draft_or_closed_jobs(): void
    {
        // Lowongan closed
        $closedJob = JobOpening::where('status', 'closed')->first();
        $this->assertNotNull($closedJob);

        $fakePdf = UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf');
        $response = $this->postJson("/api/public/jobs/{$closedJob->id}/applications", [
            'full_name' => 'Tester Closed',
            'email' => 'tester.closed@example.com',
            'phone' => '08111222333',
            'cv' => $fakePdf,
            'consent' => true,
        ]);

        $response->assertStatus(422);
    }
}
