<?php

use App\Http\Controllers\Api\ApplicantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\JobOpeningController;
use App\Http\Controllers\Api\PipelineController;
use App\Http\Controllers\Api\PublicCareerController;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Public Career Endpoints (Master Plan 7)
Route::get('/public/jobs', [PublicCareerController::class, 'index']);
Route::get('/public/jobs/{id}', [PublicCareerController::class, 'show']);
Route::post('/public/jobs/{id}/applications', [PublicCareerController::class, 'submitApplication'])
    ->middleware('throttle:20,1');

/*
|--------------------------------------------------------------------------
| Protected HR Routes (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard & Reporting Endpoints (Master Plan 7)
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
    Route::get('/dashboard/application-trends', [DashboardController::class, 'applicationTrends']);
    Route::get('/dashboard/recent-applications', [DashboardController::class, 'recentApplications']);

    // Job Management Endpoints
    Route::get('/jobs', [JobOpeningController::class, 'index']);
    Route::post('/jobs', [JobOpeningController::class, 'store']);
    Route::get('/jobs/{id}', [JobOpeningController::class, 'show']);
    Route::put('/jobs/{id}', [JobOpeningController::class, 'update']);
    Route::delete('/jobs/{id}', [JobOpeningController::class, 'destroy']);
    Route::patch('/jobs/{id}/status', [JobOpeningController::class, 'updateStatus']);

    // Applicant Management Endpoints
    Route::get('/applications', [ApplicantController::class, 'index']);
    Route::get('/applications/{id}', [ApplicantController::class, 'show']);
    Route::get('/applications/{id}/cv', [ApplicantController::class, 'downloadCv']);

    // Recruitment Pipeline & Status Transition (Master Plan 7)
    Route::get('/pipeline', [PipelineController::class, 'index']);
    Route::patch('/applications/{id}/status', [PipelineController::class, 'updateStatus']);

    // Evaluation Notes Endpoints (Master Plan 7)
    Route::get('/applications/{id}/evaluations', [PipelineController::class, 'listEvaluations']);
    Route::post('/applications/{id}/evaluations', [PipelineController::class, 'addEvaluation']);
    Route::delete('/evaluations/{id}', [PipelineController::class, 'deleteEvaluation']);

    // Ping check
    Route::get('/hr/ping', function (Request $request) {
        return ApiResponse::success([
            'auth' => true,
            'user' => $request->user()->only('id', 'name', 'email'),
            'timestamp' => now()->toIso8601String(),
        ], 'Akses internal HR valid.');
    });
});
