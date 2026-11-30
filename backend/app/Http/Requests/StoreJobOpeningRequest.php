<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobOpeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string'],
            'responsibilities' => ['nullable', 'string'],
            'qualifications' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,published,closed'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul posisi wajib diisi.',
            'description.required' => 'Deskripsi pekerjaan wajib diisi.',
            'status.in' => 'Status lowongan harus bernilai draft, published, atau closed.',
            'deadline.date' => 'Batas akhir lamaran harus berupa tanggal yang valid.',
        ];
    }
}
