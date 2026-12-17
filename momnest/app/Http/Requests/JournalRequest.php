<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalRequest extends FormRequest
{
    private const DATE_TIME_RULES = 'bail|required|date_format:Y-m-d H:i:s,Y-m-d\\TH:i:s,Y-m-d\\TH:i,Y-m-d H:i,Y-m-d|after_or_equal:1753-01-01';

    public function rules(): array
    {
        return match ($this->route('section')) {
            'weights' => ['recorded_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'kg' => 'required|numeric|between:20,350'],
            'water' => ['ml' => 'required|integer|between:1,3000'],
            'meals' => [
                'food_id' => ['nullable', Rule::exists('foods', 'id')->where('active', true)],
                'food_name' => 'nullable|required_without:food_id|string|max:150',
                'recorded_at' => self::DATE_TIME_RULES.'|before_or_equal:now',
                'meal' => 'required|in:breakfast,lunch,dinner,snack', 'grams' => 'required|numeric|between:1,5000',
                'nutrients' => 'sometimes|array|max:12', 'nutrients.*' => 'nullable|numeric|between:0,100000',
            ],
            default => [
                'title' => 'required|string|max:150', 'notes' => 'nullable|string|max:3000',
                'recorded_at' => self::DATE_TIME_RULES, 'completed' => 'sometimes|boolean',
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            ],
        };
    }
}
