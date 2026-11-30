<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Evaluation;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PipelineController extends Controller
{
    /**
     * Mengambil seluruh data kandidat dikelompokkan ke dalam 5 kolom pipeline:
     * applied, screening, interview, hired, rejected (Master Plan 3.7)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Application::with([
            'applicant:id,full_name,email,phone',
            'job:id,title,department,location',
        ]);

        if ($jobId = $request->input('job_id')) {
            $query->where('job_id', $jobId);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('applicant', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $applications = $query->orderBy('applied_at', 'desc')->get();

        // Kelompokkan per status
        $stages = [
            'applied' => [],
            'screening' => [],
            'interview' => [],
            'hired' => [],
            'rejected' => [],
        ];

        foreach ($applications as $app) {
            if (isset($stages[$app->status])) {
                $stages[$app->status][] = $app;
            }
        }

        return ApiResponse::success([
            'stages' => $stages,
            'counts' => [
                'applied' => count($stages['applied']),
                'screening' => count($stages['screening']),
                'interview' => count($stages['interview']),
                'hired' => count($stages['hired']),
                'rejected' => count($stages['rejected']),
                'total' => $applications->count(),
            ],
        ], 'Data recruitment pipeline berhasil diambil.');
    }

    /**
     * Memperbarui tahapan status seleksi kandidat & mencatat log riwayat (Master Plan 3.7 & 3.9)
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:applied,screening,interview,hired,rejected'],
        ], [
            'status.in' => 'Status tahapan tidak valid.',
        ]);

        $application = Application::find($id);

        if (! $application) {
            return ApiResponse::error('Lamaran kandidat tidak ditemukan.', null, 404);
        }

        $oldStatus = $application->status;
        $newStatus = $request->status;

        if ($oldStatus === $newStatus) {
            return ApiResponse::success($application, 'Status tidak mengalami perubahan.');
        }

        return DB::transaction(function () use ($application, $oldStatus, $newStatus, $request) {
            $application->status = $newStatus;
            $application->save();

            // Catat log riwayat perubahan status (Master Plan 3.9)
            ApplicationStatusHistory::create([
                'application_id' => $application->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'created_at' => now(),
            ]);

            $application->load(['applicant', 'job', 'statusHistories.user:id,name,email']);

            return ApiResponse::success(
                $application,
                "Status kandidat berhasil diubah dari {$oldStatus} menjadi {$newStatus}."
            );
        });
    }

    /**
     * Mengambil daftar catatan evaluasi untuk suatu lamaran (Master Plan 3.8)
     */
    public function listEvaluations(int $id): JsonResponse
    {
        $application = Application::find($id);

        if (! $application) {
            return ApiResponse::error('Lamaran kandidat tidak ditemukan.', null, 404);
        }

        $evaluations = Evaluation::with('user:id,name,email')
            ->where('application_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return ApiResponse::success($evaluations, 'Catatan evaluasi berhasil diambil.');
    }

    /**
     * Menambahkan catatan evaluasi internal oleh HR (Master Plan 3.8)
     */
    public function addEvaluation(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ], [
            'note.required' => 'Isi catatan evaluasi wajib diisi.',
        ]);

        $application = Application::find($id);

        if (! $application) {
            return ApiResponse::error('Lamaran kandidat tidak ditemukan.', null, 404);
        }

        $evaluation = Evaluation::create([
            'application_id' => $application->id,
            'user_id' => $request->user()->id,
            'note' => $request->note,
        ]);

        $evaluation->load('user:id,name,email');

        return ApiResponse::success($evaluation, 'Catatan evaluasi berhasil ditambahkan.', 201);
    }

    /**
     * Menghapus catatan evaluasi
     */
    public function deleteEvaluation(int $id): JsonResponse
    {
        $evaluation = Evaluation::find($id);

        if (! $evaluation) {
            return ApiResponse::error('Catatan evaluasi tidak ditemukan.', null, 404);
        }

        $evaluation->delete();

        return ApiResponse::success(null, 'Catatan evaluasi berhasil dihapus.');
    }
}
