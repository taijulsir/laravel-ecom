<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = ReportType::tryFrom($this->string('type')->value());

        return $type === null || $this->user()->can($type->requiredPermission()->value);
    }

    public function rules(): array
    {
        return [
            /** @example orders */
            'type' => ['required', Rule::enum(ReportType::class)],
            /** @example 2026-01-01 */
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
        ];
    }
}
