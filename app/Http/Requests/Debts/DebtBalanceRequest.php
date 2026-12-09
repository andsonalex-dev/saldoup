<?php

namespace App\Http\Requests\Debts;

use Illuminate\Foundation\Http\FormRequest;

class DebtBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The service verifies membership, permission and resource visibility.
    }

    public function rules(): array
    {
        return [
            'amount' => 'required|string',
            'as_of' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:9999-12-31',
            'source' => 'required|string|max:150',
            'is_overdue' => 'required|boolean',
            'idempotency_key' => 'required|uuid',
        ];
    }
}
