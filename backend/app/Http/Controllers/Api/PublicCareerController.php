<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitApplicationRequest;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\JobOpening;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicCareerController extends Controller
{
    /**
     * Menampilkan daftar lowongan yang berstatus Published dan belum melewati deadline (Master Plan 3.1)
     */
    public function index(Request $request): JsonResponse
    {
        $query = JobOpening::query()
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('deadline')
                  ->orWhere('deadline', '>=', now()->toDateString());
            });

        // Pencarian judul, departemen, atau lokasi
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter lokasi
        if ($location = $request->input('location')) {
            $query->where('location', 'like', "%{$location}%");
        }

        // Filter tipe pekerjaan
        if ($type = $request->input('employment_type')) {
            $query->where('employment_type', $type);
        }

        // Filter departemen
        if ($dept = $request->input('department')) {
            $query->where('department', $dept);
        }

        $jobs = $query->orderBy('created_at', 'desc')->paginate(12);

        return ApiResponse::success($jobs, 'Daftar lowongan publik berhasil diambil.');
    }

    /**
     * Menampilkan detail lowongan publik
     */
    public function show(int $id): JsonResponse
    {
        $job = JobOpening::query()
            ->where('id', $id)
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('deadline')
                  ->orWhere('deadline', '>=', now()->toDateString());
            })
            ->first();

        if (! $job) {
            return ApiResponse::error('Lowongan pekerjaan tidak ditemukan atau sudah tidak menerima lamaran.', null, 404);
        }

        return ApiResponse::success($job, 'Detail lowongan berhasil diambil.');
    }

    /**
     * Mengirimkan lamaran pekerjaan oleh pelamar tanpa perlu login (Master Plan 3.2 & 8)
     */
    public function submitApplication(SubmitApplicationRequest $request, int $id): JsonResponse
    {
        $job = JobOpening::find($id);

        if (! $job || $job->status !== 'published') {
            return ApiResponse::error('Lowongan ini sedang tidak aktif menerima lamaran.', null, 422);
        }

        if ($job->deadline && $job->deadline->isPast() && ! $job->deadline->isToday()) {
            return ApiResponse::error('Batas akhir penerimaan lamaran untuk posisi ini telah berakhir.', null, 422);
        }

        $email = strtolower(trim($request->email));

        // Cek duplikasi lamaran untuk email yang sama pada lowongan ini (Master Plan 3.2)
        $existingApplicant = Applicant::where('email', $email)->first();
        if ($existingApplicant) {
            $hasAlreadyApplied = Application::where('job_id', $job->id)
                ->where('applicant_id', $existingApplicant->id)
                ->exists();

            if ($hasAlreadyApplied) {
                return ApiResponse::error('Anda sudah pernah mengajukan lamaran untuk posisi ini sebelumnya.', null, 422);
            }
        }

        return DB::transaction(function () use ($request, $job, $email, $existingApplicant) {
            // 1. Simpan atau perbarui data pelamar
            if (! $existingApplicant) {
                $applicant = Applicant::create([
                    'full_name' => $request->full_name,
                    'email' => $email,
                    'phone' => $request->phone,
                ]);
            } else {
                $applicant = $existingApplicant;
                // Perbarui kontak terbaru jika ada perubahan
                $applicant->update([
                    'full_name' => $request->full_name,
                    'phone' => $request->phone,
                ]);
            }

            // 2. Simpan CV di private storage dengan nama acak aman (Master Plan 8)
            $file = $request->file('cv');
            $randomFileName = Str::random(40) . '.pdf';
            $cvPath = $file->storeAs('resumes', $randomFileName, 'local');

            // 3. Buat record lamaran
            $application = Application::create([
                'job_id' => $job->id,
                'applicant_id' => $applicant->id,
                'cv_path' => $cvPath,
                'cover_message' => $request->cover_message,
                'status' => 'applied',
                'applied_at' => now(),
            ]);

            // 4. Catat riwayat status pertama
            ApplicationStatusHistory::create([
                'application_id' => $application->id,
                'user_id' => null, // Dibuat pelamar publik
                'old_status' => null,
                'new_status' => 'applied',
                'created_at' => now(),
            ]);

            return ApiResponse::success([
                'application_id' => $application->id,
                'job_title' => $job->title,
                'applicant_name' => $applicant->full_name,
                'applicant_email' => $applicant->email,
                'applied_at' => $application->applied_at->toIso8601String(),
            ], 'Lamaran Anda berhasil dikirim. Tim HR kami akan meninjau berkas Anda.', 201);
        });
    }
}
