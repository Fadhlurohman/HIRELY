<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Evaluation;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun HR / Admin untuk demonstrasi (sesuai Master Plan 10 & 14)
        $admin = User::firstOrCreate(
            ['email' => 'admin@hirely.local'],
            [
                'name' => 'HR Administrator',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Data lowongan realistis sesuai Master Plan 10
        $jobsData = [
            [
                'title' => 'Frontend Developer',
                'department' => 'Engineering',
                'location' => 'Jakarta (Hybrid)',
                'employment_type' => 'Full-time',
                'description' => 'Kami mencari Frontend Developer berpengalaman dengan Vue.js atau React untuk membangun antarmuka pengguna yang cepat, elegan, dan andal.',
                'responsibilities' => "- Mengembangkan komponen UI modern menggunakan Vue 3 & Tailwind CSS.\n- Berkolaborasi dengan desainer UI/UX dan tim backend.\n- Mengoptimalkan performa aplikasi web.",
                'qualifications' => "- Minimal 2 tahun pengalaman dengan JavaScript/TypeScript & Vue/React.\n- Memahami arsitektur SPA dan state management.\n- Terbiasa menggunakan Git dan REST API.",
                'deadline' => now()->addDays(30)->toDateString(),
                'status' => 'published',
                'created_by' => $admin->id,
            ],
            [
                'title' => 'Backend Developer',
                'department' => 'Engineering',
                'location' => 'Bandung (Remote)',
                'employment_type' => 'Full-time',
                'description' => 'Mencari Backend Developer berbakat dengan keahlian Laravel & REST API untuk merancang arsitektur sistem yang skalabel dan aman.',
                'responsibilities' => "- Merancang skema database dan endpoint RESTful API.\n- Mengimplementasikan standar keamanan autentikasi dan validasi data.\n- Melakukan integrasi third-party service.",
                'qualifications' => "- Minimal 2 tahun pengalaman kerja dengan PHP/Laravel.\n- Menguasai MySQL, Eloquent ORM, dan optimasi query.\n- Paham tentang testing dan CI/CD dasar.",
                'deadline' => now()->addDays(20)->toDateString(),
                'status' => 'published',
                'created_by' => $admin->id,
            ],
            [
                'title' => 'UI/UX Designer',
                'department' => 'Product Design',
                'location' => 'Jakarta (Onsite)',
                'employment_type' => 'Full-time',
                'description' => 'Bertanggung jawab dalam merancang pengalaman pengguna produk SaaS yang intuitif dan profesional.',
                'responsibilities' => "- Membuat wireframe, user flow, dan interactive prototype di Figma.\n- Menjaga konsistensi design tokens dan component library.\n- Melakukan user testing.",
                'qualifications' => "- Portofolio desain produk web/SaaS yang kuat.\n- Penguasaan Figma, auto-layout, dan design systems.\n- Komunikasi visual yang sangat baik.",
                'deadline' => now()->addDays(15)->toDateString(),
                'status' => 'published',
                'created_by' => $admin->id,
            ],
            [
                'title' => 'IT Support Specialist',
                'department' => 'Operations',
                'location' => 'Jakarta (Onsite)',
                'employment_type' => 'Full-time',
                'description' => 'Menangani pemeliharaan perangkat keras, jaringan internal, dan kelancaran infrastruktur kerja operasional.',
                'responsibilities' => "- Membantu troubleshooting perangkat dan konektivitas kantor.\n- Manajemen inventaris perangkat lunak dan keras.",
                'qualifications' => "- Lulusan D3/S1 Teknik Informatika / Ilmu Komputer.\n- Pengalaman konfigurasi LAN, Router, dan OS Windows/Linux.",
                'deadline' => now()->addDays(10)->toDateString(),
                'status' => 'draft',
                'created_by' => $admin->id,
            ],
            [
                'title' => 'HR & Talent Acquisition Officer',
                'department' => 'Human Resources',
                'location' => 'Jakarta (Hybrid)',
                'employment_type' => 'Full-time',
                'description' => 'Mengelola proses end-to-end rekrutmen karyawan mulai dari sourcing lowongan hingga onboarding kandidat terpilih.',
                'responsibilities' => "- Mempublikasikan lowongan kerja dan mengelola pipeline pelamar di ATS.\n- Menjadwalkan dan memfasilitasi wawancara kandidat.",
                'qualifications' => "- Pengalaman 1-3 tahun di bidang recruitment/talent acquisition.\n- Kemampuan interpersonal dan organisasi yang tinggi.",
                'deadline' => now()->subDays(5)->toDateString(), // Closed lowongan
                'status' => 'closed',
                'created_by' => $admin->id,
            ],
        ];

        $createdJobs = [];
        foreach ($jobsData as $item) {
            $createdJobs[] = JobOpening::create($item);
        }

        // 3. Data pelamar demonstrasi dengan variasi status pipeline (Applied, Screening, Interview, Hired, Rejected)
        $candidates = [
            [
                'name' => 'Dimas Pratama',
                'email' => 'dimas.pratama@example.com',
                'phone' => '081234567890',
                'job_index' => 0, // Frontend
                'status' => 'applied',
                'message' => 'Saya sangat antusias melamar posisi Frontend Developer dengan bekal pengalaman 3 tahun Vue.',
                'eval_note' => null,
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti.rahma@example.com',
                'phone' => '082212345678',
                'job_index' => 0, // Frontend
                'status' => 'screening',
                'message' => 'Melampirkan portofolio proyek Vue 3 dan Tailwind saya.',
                'eval_note' => 'CV sangat menarik, portofolio live demo rapi. Lanjut cek kualifikasi teknis.',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'phone' => '081398765432',
                'job_index' => 1, // Backend
                'status' => 'interview',
                'message' => 'Saya memiliki pengalaman Laravel berskala tinggi dan optimasi query database.',
                'eval_note' => 'Hasil coding assessment memuaskan. Dijadwalkan interview teknis minggu ini.',
            ],
            [
                'name' => 'Anisa Maharani',
                'email' => 'anisa.m@example.com',
                'phone' => '081987654321',
                'job_index' => 2, // UI/UX
                'status' => 'hired',
                'message' => 'Sangat senang mendapat kesempatan bergabung membangun produk di HIRELY.',
                'eval_note' => 'Desain case study luar biasa, budaya kerja sangat cocok. Disetujui Hired.',
            ],
            [
                'name' => 'Rian Hidayat',
                'email' => 'rian.h@example.com',
                'phone' => '085712349999',
                'job_index' => 1, // Backend
                'status' => 'rejected',
                'message' => 'Halo tim HR, mohon pertimbangkan lamaran saya untuk posisi backend developer.',
                'eval_note' => 'Belum memenuhi kualifikasi minimum pengalaman Laravel yang dibutuhkan untuk posisi ini.',
            ],
        ];

        foreach ($candidates as $cand) {
            $applicant = Applicant::create([
                'full_name' => $cand['name'],
                'email' => $cand['email'],
                'phone' => $cand['phone'],
            ]);

            $job = $createdJobs[$cand['job_index']];

            $application = Application::create([
                'job_id' => $job->id,
                'applicant_id' => $applicant->id,
                'cv_path' => 'resumes/demo_sample_resume.pdf',
                'cover_message' => $cand['message'],
                'status' => $cand['status'],
                'applied_at' => now()->subDays(rand(1, 10)),
            ]);

            // Status history awal
            ApplicationStatusHistory::create([
                'application_id' => $application->id,
                'user_id' => null, // Sistem / pelamar
                'old_status' => null,
                'new_status' => 'applied',
                'created_at' => $application->applied_at,
            ]);

            if ($cand['status'] !== 'applied') {
                ApplicationStatusHistory::create([
                    'application_id' => $application->id,
                    'user_id' => $admin->id,
                    'old_status' => 'applied',
                    'new_status' => $cand['status'],
                    'created_at' => now()->subDays(1),
                ]);
            }

            // Catatan evaluasi jika ada
            if ($cand['eval_note']) {
                Evaluation::create([
                    'application_id' => $application->id,
                    'user_id' => $admin->id,
                    'note' => $cand['eval_note'],
                ]);
            }
        }
    }
}
