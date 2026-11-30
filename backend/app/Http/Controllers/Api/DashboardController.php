<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobOpening;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Ringkasan statistik rekrutmen aktual dari database (Master Plan 3.4 & 7)
     */
    public function summary(): JsonResponse
    {
        $activeJobs = JobOpening::where('status', 'published')->count();
        $draftJobs = JobOpening::where('status', 'draft')->count();
        $closedJobs = JobOpening::where('status', 'closed')->count();

        $totalApplications = Application::count();
        $newApplications = Application::where('status', 'applied')->count();
        $inProgressApplications = Application::whereIn('status', ['screening', 'interview'])->count();
        $hiredApplications = Application::where('status', 'hired')->count();
        $rejectedApplications = Application::where('status', 'rejected')->count();

        return ApiResponse::success([
            'jobs' => [
                'active' => $activeJobs,
                'draft' => $draftJobs,
                'closed' => $closedJobs,
                'total' => $activeJobs + $draftJobs + $closedJobs,
            ],
            'applications' => [
                'total' => $totalApplications,
                'applied' => $newApplications,
                'in_progress' => $inProgressApplications,
                'hired' => $hiredApplications,
                'rejected' => $rejectedApplications,
            ],
        ], 'Ringkasan statistik rekrutmen berhasil diambil.');
    }

    /**
     * Grafik tren jumlah lamaran berdasarkan periode harian (Master Plan 3.4 & 7)
     */
    public function applicationTrends(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 14);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }

        $startDate = Carbon::now()->subDays($days - 1)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $rawCounts = Application::query()
            ->select(DB::raw('DATE(applied_at) as date'), DB::raw('COUNT(*) as total'))
            ->whereBetween('applied_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('total', 'date')
            ->toArray();

        $labels = [];
        $values = [];

        for ($i = 0; $i < $days; $i++) {
            $current = $startDate->copy()->addDays($i);
            $dateKey = $current->toDateString();
            $labels[] = $current->translatedFormat('d M');
            $values[] = (int) ($rawCounts[$dateKey] ?? 0);
        }

        return ApiResponse::success([
            'days' => $days,
            'labels' => $labels,
            'values' => $values,
            'total_in_period' => array_sum($values),
        ], 'Tren lamaran berhasil diambil.');
    }

    /**
     * Ringkasan lamaran terbaru untuk dashboard HR (Master Plan 3.4 & 7)
     */
    public function recentApplications(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->input('limit', 5), 1), 20);

        $recent = Application::with([
            'applicant:id,full_name,email',
            'job:id,title,department',
        ])
            ->orderBy('applied_at', 'desc')
            ->limit($limit)
            ->get();

        return ApiResponse::success($recent, 'Daftar lamaran terbaru berhasil diambil.');
    }
}
