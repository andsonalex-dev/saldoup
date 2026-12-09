<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['workspace_id', 'debt_id', 'created_by', 'amount', 'as_of', 'is_overdue', 'source', 'idempotency_key', 'payload_hash'])]
class DebtBalance extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'as_of' => 'date', 'is_overdue' => 'boolean'];
    }
}
