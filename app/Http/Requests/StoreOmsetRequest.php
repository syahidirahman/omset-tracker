<?php

namespace App\Http\Requests;

use App\Http\Controllers\OmsetController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOmsetRequest extends FormRequest
{
    /**
     * The key to be used for the view error bag.
     *
     * @var string
     */
    protected $errorBag = 'omset';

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
            'date' => ['required', 'date'],
            'omset' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'range' => ['nullable', 'string', Rule::in(OmsetController::ALLOWED_RANGES)],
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
            'date.required' => 'Tanggal wajib diisi.',
            'date.date' => 'Format tanggal tidak valid.',
            'omset.required' => 'Nominal omset wajib diisi.',
            'omset.numeric' => 'Nominal omset harus berupa angka.',
            'omset.min' => 'Nominal omset tidak boleh bernilai negatif.',
            'omset.max' => 'Nominal omset melebihi batas maksimum penyimpanan.',
        ];
    }
}
