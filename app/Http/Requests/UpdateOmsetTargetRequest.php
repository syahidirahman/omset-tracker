<?php

namespace App\Http\Requests;

use App\Http\Controllers\OmsetController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOmsetTargetRequest extends FormRequest
{
    /**
     * The key to be used for the view error bag.
     *
     * @var string
     */
    protected $errorBag = 'targets';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize blank inputs to null so targets can be cleared.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'daily_target' => $this->input('daily_target') === '' ? null : $this->input('daily_target'),
            'monthly_target' => $this->input('monthly_target') === '' ? null : $this->input('monthly_target'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'daily_target' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'monthly_target' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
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
            'daily_target.numeric' => 'Target harian harus berupa angka.',
            'daily_target.min' => 'Target harian tidak boleh negatif.',
            'daily_target.max' => 'Target harian melebihi batas maksimum penyimpanan.',
            'monthly_target.numeric' => 'Target bulanan harus berupa angka.',
            'monthly_target.min' => 'Target bulanan tidak boleh negatif.',
            'monthly_target.max' => 'Target bulanan melebihi batas maksimum penyimpanan.',
        ];
    }
}
