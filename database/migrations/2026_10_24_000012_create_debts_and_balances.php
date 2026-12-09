<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('creditor', 150);
            $table->enum('kind', ['credit_card', 'bank_loan', 'payroll_loan', 'other']);
            $table->enum('visibility', ['private', 'shared']);
            $table->char('currency', 3)->default('BRL');
            $table->decimal('original_amount', 15, 2)->nullable();
            $table->date('originated_on')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('card_id')->nullable();
            $table->uuid('idempotency_key');
            $table->char('payload_hash', 64);
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index(['workspace_id', 'visibility', 'created_by']);
            $table->foreign(['workspace_id', 'account_id'])->references(['workspace_id', 'id'])->on('accounts')->restrictOnDelete();
            $table->foreign(['workspace_id', 'card_id'])->references(['workspace_id', 'id'])->on('credit_cards')->restrictOnDelete();
        });
        Schema::create('debt_balances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('debt_id');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('as_of');
            $table->boolean('is_overdue');
            $table->string('source', 150);
            $table->uuid('idempotency_key');
            $table->char('payload_hash', 64);
            $table->timestamps();
            $table->foreign(['workspace_id', 'debt_id'])->references(['workspace_id', 'id'])->on('debts')->restrictOnDelete();
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index(['workspace_id', 'debt_id', 'as_of', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_balances');
        Schema::dropIfExists('debts');
    }
};
