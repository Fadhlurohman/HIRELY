<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('job_openings')->cascadeOnDelete();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->string('cv_path');
            $table->text('cover_message')->nullable();
            $table->enum('status', ['applied', 'screening', 'interview', 'hired', 'rejected'])->default('applied')->index();
            $table->timestamp('applied_at')->useCurrent()->index();
            $table->timestamps();

            // Mencegah duplikasi lamaran untuk pelamar yang sama pada lowongan yang sama (sesuai Master Plan 3.2 & 6)
            $table->unique(['job_id', 'applicant_id'], 'unique_job_applicant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
