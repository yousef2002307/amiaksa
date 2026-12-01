<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $min = (int) config('marketplace.min_milestones_per_contract', 1);
        $max = (int) config('marketplace.max_milestones_per_contract', 10);

        return [
            'milestones' => ['required', 'array', "min:{$min}", "max:{$max}"],
            'milestones.*.title' => ['required', 'string', 'min:2', 'max:255'],
            'milestones.*.description' => ['nullable', 'string', 'max:2000'],
            'milestones.*.amount_halalas' => ['required', 'integer', 'min:100'],
        ];
    }
}
