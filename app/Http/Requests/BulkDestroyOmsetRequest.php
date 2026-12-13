<?php

namespace App\Http\Requests;

use App\Http\Controllers\OmsetController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkDestroyOmsetRequest extends FormRequest
{
    /**
     * The key to be used for the view error bag.
     *
     * @var string
     */
    protected $errorBag = 'omsetBulk';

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
            'mode' => ['required', 'string', Rule::in(['selected', 'range'])],
            'range' => ['nullable', 'string', Rule::in(OmsetController::ALLOWED_RANGES)],
            'ids' => ['required_if:mode,selected', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('omset_entries', 'id')],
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
            'mode.required' => 'Jenis penghapusan wajib ditentukan.',
            'mode.in' => 'Jenis penghapusan tidak valid.',
            'ids.required_if' => 'Pilih minimal satu catatan omset yang ingin dihapus.',
            'ids.min' => 'Pilih minimal satu catatan omset yang ingin dihapus.',
            'ids.*.exists' => 'Salah satu catatan yang dipilih sudah tidak tersedia.',
        ];
    }
}
