<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'cover_message' => ['nullable', 'string', 'max:3000'],
            'cv' => ['required', 'file', 'mimes:pdf', 'max:5120'], // Max 5MB PDF sesuai Master Plan 3.2 & 8
            'consent' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'cv.required' => 'File CV wajib diunggah.',
            'cv.file' => 'CV harus berupa file yang valid.',
            'cv.mimes' => 'Format file CV harus PDF (.pdf).',
            'cv.max' => 'Ukuran file CV maksimal 5MB.',
            'consent.accepted' => 'Anda harus menyetujui pemrosesan data lamaran.',
        ];
    }
}
