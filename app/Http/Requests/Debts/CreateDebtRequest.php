<?php

namespace App\Http\Requests\Debts;

use App\Models\Debt;
use Illuminate\Validation\Rule;

class CreateDebtRequest extends DebtBalanceRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'name' => 'required|string|max:150',
            'creditor' => 'required|string|max:150',
            'kind' => ['required', Rule::in(array_keys(Debt::KINDS))],
            'kind_detail' => 'exclude_unless:kind,other|required|string|max:100',
            'shared' => 'required|boolean',
            'original_amount' => 'nullable|string',
            'originated_on' => 'nullable|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:as_of',
            'account_id' => 'nullable|integer|min:1|prohibits:card_id',
            'card_id' => 'nullable|integer|min:1|prohibits:account_id',
        ];
    }
}
