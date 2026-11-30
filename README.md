# HIRELY — Applicant Tracking System

HIRELY adalah aplikasi web *Applicant Tracking System* (ATS) untuk mengelola proses rekrutmen secara terpusat, mulai dari publikasi lowongan kerja, penerimaan lamaran publik beserta berkas CV, pemantauan tahapan seleksi kandidat (*recruitment pipeline*), hingga pencatatan evaluasi oleh tim HR.

---

## Gambaran Umum

### Permasalahan yang Diselesaikan
Pengelolaan rekrutmen secara manual atau melalui kanal yang terpisah sering menimbulkan beberapa kendala:
- Data pelamar dan berkas CV tersebar sehingga sulit ditelusuri kembali.
- Tim HR kesulitan memantau posisi kandidat pada setiap tahapan seleksi.
- Riwayat perubahan status kandidat dan catatan evaluasi wawancara tidak terdokumentasi secara terstruktur.
- Status lowongan aktif dan batas waktu penerimaan tidak terkelola dalam satu sistem.

### Cara Kerja dan Target Pengguna
HIRELY memisahkan antarmuka untuk dua kelompok pengguna utama:
1. **Pelamar / Pencari Kerja**: Mengakses portal karier publik tanpa perlu membuat akun untuk mencari lowongan aktif, membaca kualifikasi, dan mengirimkan lamaran beserta CV dalam format PDF.
2. **Tim HR (Internal)**: Masuk ke portal HR yang terproteksi autentikasi untuk mengelola lowongan, meninjau profil pelamar dan mengunduh CV, memindahkan kandidat antar tahapan seleksi pada papan *pipeline*, serta mencatat evaluasi internal.

---

## Fitur Utama

### 1. Portal Karier Publik (Pelamar)
- **Daftar Lowongan Aktif**: Menampilkan lowongan berstatus `published` yang belum melewati batas waktu (*deadline*).
- **Pencarian dan Filter**: Pencarian berdasarkan kata kunci serta penyaringan berdasarkan departemen dan tipe pekerjaan.
- **Detail Lowongan**: Menampilkan deskripsi pekerjaan, tanggung jawab, dan kualifikasi.
- **Formulir Lamaran Publik**: Mendukung pengunggahan CV berformat PDF (maksimal 5 MB), persetujuan kebijakan privasi, pencegahan lamaran ganda berdasarkan kombinasi email dan lowongan, serta konfirmasi pengiriman lamaran.

### 2. Portal Internal HR
- **Dashboard dan Ringkasan Rekrutmen**: Menampilkan statistik aktual dari database (lowongan aktif, total lamaran, belum ditinjau, dalam seleksi, diterima), grafik tren lamaran harian (7, 14, atau 30 hari), dan daftar lamaran terbaru.
- **Manajemen Lowongan**: Pembuatan, pembaruan, penghapusan, pencarian, filter, serta pengaturan status publikasi lowongan (`draft`, `published`, `closed`), termasuk proteksi penghapusan untuk lowongan yang sudah memiliki pelamar.
- **Manajemen Pelamar**: Daftar seluruh pelamar dengan filter lowongan dan status, halaman detail kandidat, serta pengunduhan berkas CV melalui endpoint terproteksi.
- **Recruitment Pipeline**: Papan Kanban 5 tahapan (*Applied*, *Screening*, *Interview*, *Hired*, *Rejected*) dengan dukungan *drag-and-drop* maupun pemilihan status melalui dropdown.
- **Catatan Evaluasi dan Riwayat Aktivitas**: Pencatatan evaluasi privat HR pada profil kandidat serta pencatatan otomatis setiap perubahan status seleksi.

---

## Teknologi yang Digunakan

- **Frontend**: Vue 3 (`<script setup lang="ts">`), TypeScript, Vite, Tailwind CSS v4
- **Backend**: PHP 8.2+, Laravel 12
- **Database**: MySQL / MariaDB
- **Autentikasi**: Laravel Sanctum (Bearer Token)
- **Tools dan Library**:
  - Frontend: Vue Router 4, Pinia, Axios, Chart.js (`vue-chartjs`), Lucide Icons (`lucide-vue-next`)
  - Backend: Eloquent ORM, Form Request Validation, Laravel Local Storage, PHPUnit

---

## Arsitektur Aplikasi

HIRELY menggunakan arsitektur terpisah (*decoupled*) antara aplikasi frontend (*Single Page Application*) dan backend (*REST API*). Frontend berkomunikasi dengan backend melalui HTTP JSON menggunakan Axios. Seluruh endpoint internal HR dilindungi oleh token Bearer Laravel Sanctum, sedangkan berkas CV yang diunggah pelamar disimpan pada disk lokal privat di luar folder `public/` dan hanya dapat diunduh melalui endpoint terautentikasi.

```mermaid
flowchart LR
    Pelamar["Pelamar (Browser)"] -->|Akses Portal Karier| Frontend["Frontend (Vue 3 SPA)"]
    HR["Tim HR (Browser)"] -->|Login & Kelola Rekrutmen| Frontend
    Frontend -->|REST API JSON + Bearer Token| Backend["Backend (Laravel 12 API)"]
    Backend -->|Query & Transaksi| DB[("MySQL / MariaDB")]
    Backend -->|Simpan & Baca CV Privat| Storage["Local Storage (storage/app/resumes)"]
```

---

## Struktur Proyek

```text
hirely/
├── asset/                        # Aset logo proyek (logo.png)
├── backend/                      # REST API Laravel 12
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/  # Controller endpoint publik & internal HR
│   │   │   └── Requests/         # Validasi input Form Request
│   │   ├── Models/               # Model Eloquent (User, JobOpening, Application, dll.)
│   │   └── Support/              # Helper respons API terstandar
│   ├── config/                   # Konfigurasi Laravel, CORS, dan Sanctum
│   ├── database/
│   │   ├── migrations/           # Skema tabel database
│   │   └── seeders/              # Seeder akun HR dan data awal
│   ├── routes/api.php            # Definisi rute REST API
│   ├── storage/app/resumes/      # Direktori penyimpanan privat berkas CV PDF
│   └── tests/Feature/            # Pengujian fitur API (PHPUnit)
├── frontend/                     # SPA Vue 3 + TypeScript + Tailwind CSS
│   ├── public/                   # Aset statis publik termasuk logo aplikasi
│   ├── src/
│   │   ├── layouts/              # Layout publik dan dashboard HR
│   │   ├── router/               # Konfigurasi rute dan guard autentikasi
│   │   ├── services/             # Klien Axios dan layanan pemanggil API
│   │   ├── stores/               # State management Pinia
│   │   └── views/                # Halaman publik, autentikasi, dan HR
│   └── vite.config.ts            # Konfigurasi Vite
└── README.md
```

---

## Instalasi dan Konfigurasi

### Prasyarat
- PHP >= 8.2 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
- Composer >= 2.x
- Node.js >= 20.x dan npm
- MySQL atau MariaDB

### 1. Clone Repository
```bash
git clone <url-repository>
cd hirely
```

### 2. Konfigurasi Database
Buat database MySQL kosong bernama `hirely`:
```sql
CREATE DATABASE IF NOT EXISTS hirely;
```

### 3. Instalasi dan Konfigurasi Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database dan URL frontend pada `backend/.env`:
```env
APP_NAME=HIRELY
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hirely
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi, seeder, dan server lokal backend:
```bash
php artisan migrate:fresh --seed
php artisan serve
```
Server backend berjalan pada `http://127.0.0.1:8000`.

### 4. Instalasi dan Konfigurasi Frontend
Buka terminal baru pada direktori root proyek, lalu jalankan:
```bash
cd frontend
npm install
cp .env.example .env
```

Pastikan `frontend/.env` mengarah ke URL API backend:
```env
VITE_API_URL=http://127.0.0.1:8000/api
```

Jalankan server pengembangan frontend:
```bash
npm run dev
```
Server frontend berjalan pada `http://localhost:5173`.

---

## Cara Penggunaan

### Alur Pelamar
1. Buka `http://localhost:5173/` untuk melihat daftar lowongan yang tersedia.
2. Gunakan kolom pencarian atau filter departemen dan tipe pekerjaan untuk menemukan posisi yang sesuai.
3. Buka halaman detail lowongan, isi formulir lamaran, unggah CV berformat PDF (maksimal 5 MB), centang persetujuan privasi, lalu kirim lamaran.

### Alur HR
1. Buka `http://localhost:5173/login` untuk masuk ke portal internal HR.
2. Gunakan akun demo hasil seeder berikut untuk pengujian lokal:
   - **Email**: `admin@hirely.local`
   - **Password**: `password123`
3. Setelah masuk, kelola lowongan, pantau statistik di dashboard, tinjau kandidat dan unduh CV, atau pindahkan kandidat antar tahapan pada menu *Pipeline*.

### Pengujian Otomatis
- **Backend (PHPUnit)**:
  ```bash
  cd backend
  php artisan test
  ```
- **Frontend (Type-check & Build)**:
  ```bash
  cd frontend
  npm run build
  ```

---

## Dokumentasi API

### Endpoint Publik (Tanpa Autentikasi)
| Method | Endpoint | Fungsi | Parameter / Request Body |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/public/jobs` | Mengambil daftar lowongan aktif (`published` & belum kedaluwarsa) | Query opsional: `search`, `department`, `employment_type` |
| `GET` | `/api/public/jobs/{id}` | Mengambil detail lowongan publik | Path: `id` |
| `POST` | `/api/public/jobs/{id}/applications` | Mengirim lamaran dan mengunggah CV PDF | `multipart/form-data`: `full_name`, `email`, `phone`, `portfolio_url`, `cover_letter`, `cv` (PDF), `privacy_accepted` |

### Endpoint Autentikasi
| Method | Endpoint | Fungsi | Parameter / Request Body |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/login` | Autentikasi HR dan menghasilkan Bearer token Sanctum | JSON: `email`, `password` |
| `GET` | `/api/me` | Mengambil profil pengguna HR yang sedang login | Header `Authorization: Bearer <token>` |
| `POST` | `/api/logout` | Mencabut token akses aktif | Header `Authorization: Bearer <token>` |

### Endpoint Internal HR (Wajib Header `Authorization: Bearer <token>`)
| Method | Endpoint | Fungsi | Parameter / Request Body |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/dashboard/summary` | Ringkasan statistik rekrutmen | - |
| `GET` | `/api/dashboard/application-trends` | Tren jumlah lamaran harian | Query opsional: `days` (`7`, `14`, `30`) |
| `GET` | `/api/dashboard/recent-applications` | Daftar ringkas lamaran terbaru | - |
| `GET` | `/api/jobs` | Mengambil daftar seluruh lowongan HR | Query opsional: filter & pencarian |
| `POST` | `/api/jobs` | Membuat lowongan baru | JSON: data lowongan (`title`, `department`, `location`, `employment_type`, `description`, dll.) |
| `GET` | `/api/jobs/{id}` | Mengambil detail lowongan | Path: `id` |
| `PUT` | `/api/jobs/{id}` | Memperbarui data lowongan | Path: `id`, JSON: data lowongan |
| `DELETE` | `/api/jobs/{id}` | Menghapus lowongan (jika belum ada pelamar) | Path: `id` |
| `PATCH` | `/api/jobs/{id}/status` | Mengubah status publikasi lowongan | Path: `id`, JSON: `status` (`draft`, `published`, `closed`) |
| `GET` | `/api/applications` | Mengambil daftar pelamar dengan filter dan pagination | Query opsional: `job_opening_id`, `status`, `search`, `page` |
| `GET` | `/api/applications/{id}` | Mengambil detail kandidat, evaluasi, dan riwayat status | Path: `id` |
| `GET` | `/api/applications/{id}/cv` | Mengunduh berkas CV PDF kandidat secara terproteksi | Path: `id` |
| `GET` | `/api/pipeline` | Mengambil data kandidat terkelompok per tahapan pipeline | Query opsional: `job_opening_id` |
| `PATCH` | `/api/applications/{id}/status` | Memindahkan tahapan status kandidat dan mencatat riwayat | Path: `id`, JSON: `status`, `note` (opsional) |
| `GET` | `/api/applications/{id}/evaluations` | Mengambil daftar catatan evaluasi kandidat | Path: `id` |
| `POST` | `/api/applications/{id}/evaluations` | Menambahkan catatan evaluasi internal HR | Path: `id`, JSON: `note` / `rating` |
| `DELETE` | `/api/evaluations/{id}` | Menghapus catatan evaluasi | Path: `id` |

---

## Tampilan Aplikasi

Belum terdapat tangkapan layar aplikasi di dalam repository ini. Setelah server backend dan frontend dijalankan secara lokal, tampilan aplikasi dapat diakses melalui rute berikut:
- Portal Karier Publik: `http://localhost:5173/`
- Login HR: `http://localhost:5173/login`
- Dashboard HR: `http://localhost:5173/hr/dashboard`
- Manajemen Lowongan: `http://localhost:5173/hr/jobs`
- Manajemen Pelamar: `http://localhost:5173/hr/applicants`
- Recruitment Pipeline: `http://localhost:5173/hr/pipeline`
