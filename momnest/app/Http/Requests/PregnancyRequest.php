<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PregnancyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'lmp' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'clinical_due_date' => ['nullable', 'date_format:Y-m-d', 'after:lmp'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'height_cm' => ['required', 'numeric', 'between:80,250'],
            'starting_kg' => ['required', 'numeric', 'between:20,350'],
            'current_kg' => ['nullable', 'numeric', 'between:20,350'],
            'activity' => ['required', 'in:low,moderate,high'],
            'multiple' => ['required', 'boolean'],
            'special_care' => ['required', 'boolean'],
            'early_kicks' => ['required', 'boolean'],
            'diet' => ['required', 'in:standard,vegetarian,vegan'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'dislikes' => ['nullable', 'string', 'max:500'],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
