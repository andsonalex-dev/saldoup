<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['workspace_id', 'created_by', 'name', 'creditor', 'kind', 'kind_detail', 'visibility', 'currency', 'original_amount', 'originated_on', 'account_id', 'card_id', 'idempotency_key', 'payload_hash'])]
class Debt extends Model
{
    public const KINDS = ['credit_card' => 'Cartão de crédito', 'bank_loan' => 'Empréstimo bancário', 'payroll_loan' => 'Consignado', 'other' => 'Outros'];

    public function kindLabel(): string
    {
        return $this->kind === 'other' && $this->kind_detail
            ? 'Outros — '.$this->kind_detail : self::KINDS[$this->kind];
    }

    protected function casts(): array
    {
        return ['original_amount' => 'decimal:2', 'originated_on' => 'date'];
    }

    public function balances(): HasMany
    {
        return $this->hasMany(DebtBalance::class);
    }

    public function latestBalance(): HasOne
    {
        return $this->hasOne(DebtBalance::class)->ofMany(['as_of' => 'max', 'id' => 'max']);
    }
}
