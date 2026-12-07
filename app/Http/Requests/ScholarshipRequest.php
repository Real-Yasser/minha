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
            'country' => ['required', Rule::in(array_keys(config('countries')))],
            'level' => ['required', Rule::in(Scholarship::LEVELS)],
            'field' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
            'nationality_rules' => ['nullable', 'string', 'max:2000'],
            'language_rules' => ['nullable', 'string', 'max:2000'],
            'source_url' => ['required', 'url:http,https', 'max:500'],
            'last_verified_at' => ['nullable', 'date', 'before_or_equal:today'],
            'eligible_nationalities' => ['nullable', 'array'],
            'eligible_nationalities.*' => ['string', Rule::in(array_keys(config('countries')))],
            'min_average_percent' => ['nullable', 'numeric', 'between:0,100'],
            'max_age' => ['nullable', 'integer', 'between:10,100'],
            'requires_english_proof' => ['nullable', Rule::in(['', '0', '1'])],
            'accepts_moi' => ['nullable', Rule::in(['', '0', '1'])],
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
        foreach (['covers_tuition', 'covers_stipend', 'covers_housing', 'covers_flights', 'requires_english_proof', 'accepts_moi'] as $flag) {
            // '' or missing = unknown (null), never silently turned into "no"
            $v = $this->input($flag);
            $data[$flag] = ($v === null || $v === '') ? null : $v === '1';
        }

        // no nationality selected = unknown (null), not "everyone"
        $data['eligible_nationalities'] = ! empty($data['eligible_nationalities']) ? array_values($data['eligible_nationalities']) : null;
        foreach (['min_average_percent', 'max_age'] as $n) {
            if (($data[$n] ?? '') === '') {
                $data[$n] = null;
            }
        }

        return $data;
    }
}
