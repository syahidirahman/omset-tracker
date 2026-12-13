<?php

namespace App\Http\Requests;

use App\Http\Controllers\OmsetController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportOmsetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'range' => ['nullable', 'string', Rule::in(OmsetController::ALLOWED_RANGES)],
            'start_date' => ['required_without:range', 'nullable', 'date'],
            'end_date' => ['required_without:range', 'nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'range.in' => 'Pilihan rentang ekspor tidak valid.',
            'start_date.required_without' => 'Tanggal mulai wajib dipilih.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.required_without' => 'Tanggal akhir wajib dipilih.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ];
    }
}
