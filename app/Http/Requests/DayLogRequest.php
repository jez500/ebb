<?php

namespace App\Http\Requests;

use App\Cycle\Entry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DayLogRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'flow' => ['required', 'integer', 'between:0,'.(count(Entry::FLOW) - 1)],
            'pain' => ['required', 'integer', 'between:0,'.(count(Entry::PAIN) - 1)],
            'relief' => ['required', 'boolean'],
            'symptoms' => ['present', 'array'],
            'symptoms.*' => ['distinct', Rule::in(Entry::SYMPTOMS)],
            'moods' => ['present', 'array'],
            'moods.*' => ['distinct', Rule::in(Entry::MOODS)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function entry(): Entry
    {
        return new Entry(
            $this->integer('flow'),
            $this->integer('pain'),
            $this->boolean('relief'),
            array_values($this->input('symptoms', [])),
            array_values($this->input('moods', [])),
            trim((string) $this->input('note')),
        );
    }
}
