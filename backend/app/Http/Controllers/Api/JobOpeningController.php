<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobOpeningRequest;
use App\Http\Requests\UpdateJobOpeningRequest;
use App\Models\JobOpening;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobOpeningController extends Controller
{
    /**
     * Daftar lowongan internal HR (dengan filter, pencarian, dan pagination)
     */
    public function index(Request $request): JsonResponse
    {
        $query = JobOpening::withCount('applications')
            ->with('creator:id,name,email');

        // Pencarian judul atau departemen
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter status (draft, published, closed)
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter departemen
        if ($department = $request->input('department')) {
            $query->where('department', $department);
        }

        // Pengurutan (whitelist untuk keamanan query)
        $allowedSorts = ['created_at', 'title', 'department', 'deadline', 'status'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortOrder = strtolower((string) $request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = max(1, min((int) $request->input('per_page', 10), 50));
        $jobs = $query->paginate($perPage);

        return ApiResponse::success($jobs, 'Daftar lowongan berhasil diambil.');
    }

    /**
     * Buat lowongan baru
     */
    public function store(StoreJobOpeningRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $job = JobOpening::create($data);
        $job->load('creator:id,name,email');

        return ApiResponse::success($job, 'Lowongan pekerjaan berhasil dibuat.', 201);
    }

    /**
     * Detail lowongan internal
     */
    public function show(int $id): JsonResponse
    {
        $job = JobOpening::withCount('applications')
            ->with('creator:id,name,email')
            ->find($id);

        if (! $job) {
            return ApiResponse::error('Lowongan pekerjaan tidak ditemukan.', null, 404);
        }

        return ApiResponse::success($job, 'Detail lowongan berhasil diambil.');
    }

    /**
     * Perbarui lowongan
     */
    public function update(UpdateJobOpeningRequest $request, int $id): JsonResponse
    {
        $job = JobOpening::find($id);

        if (! $job) {
            return ApiResponse::error('Lowongan pekerjaan tidak ditemukan.', null, 404);
        }

        $job->update($request->validated());
        $job->load('creator:id,name,email');
        $job->loadCount('applications');

        return ApiResponse::success($job, 'Lowongan pekerjaan berhasil diperbarui.');
    }

    /**
     * Ubah status lowongan (Draft, Published, Closed)
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        $job = JobOpening::find($id);

        if (! $job) {
            return ApiResponse::error('Lowongan pekerjaan tidak ditemukan.', null, 404);
        }

        $job->status = $request->status;
        $job->save();

        return ApiResponse::success($job, "Status lowongan berhasil diubah menjadi {$job->status}.");
    }

    /**
     * Hapus lowongan
     */
    public function destroy(int $id): JsonResponse
    {
        $job = JobOpening::withCount('applications')->find($id);

        if (! $job) {
            return ApiResponse::error('Lowongan pekerjaan tidak ditemukan.', null, 404);
        }

        // Cegah penghapusan jika sudah ada lamaran terkait untuk keamanan data
        if ($job->applications_count > 0) {
            return ApiResponse::error('Lowongan ini telah memiliki data pelamar dan tidak dapat dihapus. Silakan ubah status menjadi Ditutup (Closed).', null, 422);
        }

        $job->delete();

        return ApiResponse::success(null, 'Lowongan pekerjaan berhasil dihapus.');
    }
}
