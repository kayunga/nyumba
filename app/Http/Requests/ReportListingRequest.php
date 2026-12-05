<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportListingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'in:misleading,scam,duplicate,wrong_location,offensive,already_rented,other'],
            'details' => ['nullable', 'string', 'max:2000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
