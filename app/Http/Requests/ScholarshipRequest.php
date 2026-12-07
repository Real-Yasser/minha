<?php

namespace App\Http\Requests;

use App\Models\Scholarship;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScholarshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:255'],
            'title_ar' => ['required', 'string', 'max:255'],
            'provider_en' => ['nullable', 'string', 'max:255'],
            'provider_ar' => ['nullable', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:80'],
            'level' => ['required', Rule::in(Scholarship::LEVELS)],
            'field' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
            'nationality_rules' => ['nullable', 'string', 'max:2000'],
            'language_rules' => ['nullable', 'string', 'max:2000'],
            'source_url' => ['required', 'url:http,https', 'max:500'],
            'last_verified_at' => ['nullable', 'date', 'before_or_equal:today'],
            'covers_tuition' => ['nullable', Rule::in(['', '0', '1'])],
            'covers_stipend' => ['nullable', Rule::in(['', '0', '1'])],
            'covers_housing' => ['nullable', Rule::in(['', '0', '1'])],
            'covers_flights' => ['nullable', Rule::in(['', '0', '1'])],
        ];
    }

    /** Validated data with the four funding fields as true / false / null (unknown). */
    public function payload(): array
    {
        $data = $this->validated();
        foreach (['covers_tuition', 'covers_stipend', 'covers_housing', 'covers_flights'] as $flag) {
            // '' or missing = unknown (null), never silently turned into "no"
            $v = $this->input($flag);
            $data[$flag] = ($v === null || $v === '') ? null : $v === '1';
        }

        return $data;
    }
}
