<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProposalRequest extends FormRequest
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
        return [
            'price_halalas' => ['required', 'integer', 'min:100'],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cover_letter' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }
}
