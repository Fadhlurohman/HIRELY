<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantController extends Controller
{
    /**
     * Daftar pelamar untuk HR (pencarian nama/email, filter posisi & status, pagination) - Master Plan 3.6
     */
    public function index(Request $request): JsonResponse
    {
        $query = Application::with([
            'applicant:id,full_name,email,phone',
            'job:id,title,department,location,status',
        ]);

        // Pencarian nama atau email kandidat
        if ($search = $request->input('search')) {
            $query->whereHas('applicant', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan lowongan
        if ($jobId = $request->input('job_id')) {
            $query->where('job_id', $jobId);
        }

        // Filter berdasarkan status seleksi (applied, screening, interview, hired, rejected)
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Pengurutan tanggal lamaran (whitelist untuk keamanan query)
        $allowedSorts = ['applied_at', 'created_at', 'status'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true)
            ? $request->input('sort_by')
            : 'applied_at';
        $sortOrder = strtolower((string) $request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = max(1, min((int) $request->input('per_page', 10), 50));
        $applications = $query->paginate($perPage);

        return ApiResponse::success($applications, 'Daftar pelamar berhasil diambil.');
    }

    /**
     * Detail lengkap kandidat dan lamaran
     */
    public function show(int $id): JsonResponse
    {
        $application = Application::with([
            'applicant',
            'job',
            'evaluations.user:id,name,email',
            'statusHistories.user:id,name,email',
        ])->find($id);

        if (! $application) {
            return ApiResponse::error('Data lamaran kandidat tidak ditemukan.', null, 404);
        }

        return ApiResponse::success($application, 'Detail kandidat berhasil diambil.');
    }

    /**
     * Unduh atau preview CV melalui endpoint terproteksi autentikasi HR (Master Plan 7 & 8)
     */
    public function downloadCv(int $id): StreamedResponse|JsonResponse
    {
        $application = Application::with('applicant')->find($id);

        if (! $application) {
            return ApiResponse::error('Data lamaran tidak ditemukan.', null, 404);
        }

        if (! Storage::disk('local')->exists($application->cv_path)) {
            return ApiResponse::error('File CV tidak ditemukan di penyimpanan server.', null, 404);
        }

        $sanitizedName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $application->applicant->full_name);
        $downloadFileName = "CV_{$sanitizedName}_{$application->id}.pdf";

        return Storage::disk('local')->download(
            $application->cv_path,
            $downloadFileName,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $downloadFileName . '"',
            ]
        );
    }
}
