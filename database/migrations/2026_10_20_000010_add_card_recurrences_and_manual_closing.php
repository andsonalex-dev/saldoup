<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_purchases', function (Blueprint $t) {
            $t->enum('amount_mode', ['total', 'per_installment'])->default('total');
        });
        Schema::table('card_statements', function (Blueprint $t) {
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
        });
        Schema::create('card_recurrences', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('card_id');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('description', 150);
            $t->decimal('amount', 15, 2);
            $t->date('starts_on');
            $t->unsignedSmallInteger('months')->nullable();
            $t->date('ended_on')->nullable();
            $t->string('idempotency_key', 64);
            $t->timestamps();
            $t->unique(['workspace_id', 'idempotency_key']);
            $t->unique(['workspace_id', 'card_id', 'id']);
            $t->foreign(['workspace_id', 'card_id'])->references(['workspace_id', 'id'])->on('credit_cards')->restrictOnDelete();
        });
        Schema::create('card_recurrence_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('card_id');
            $t->unsignedBigInteger('recurrence_id');
            $t->unsignedBigInteger('statement_id');
            $t->unsignedBigInteger('purchase_id')->nullable();
            $t->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $t->date('date');
            $t->decimal('amount', 15, 2);
            $t->enum('status', ['confirmed', 'skipped']);
            $t->timestamps();
            $t->unique(['recurrence_id', 'date']);
            $t->unique('purchase_id');
            $t->foreign(['workspace_id', 'card_id', 'recurrence_id'], 'card_review_recurrence_fk')->references(['workspace_id', 'card_id', 'id'])->on('card_recurrences')->restrictOnDelete();
            $t->foreign(['workspace_id', 'card_id', 'statement_id'], 'card_review_statement_fk')->references(['workspace_id', 'card_id', 'id'])->on('card_statements')->restrictOnDelete();
            $t->foreign(['workspace_id', 'card_id', 'purchase_id'], 'card_review_purchase_fk')->references(['workspace_id', 'card_id', 'id'])->on('card_purchases')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_recurrence_reviews');
        Schema::dropIfExists('card_recurrences');
        Schema::table('card_statements', function (Blueprint $t) {
            $t->dropConstrainedForeignId('closed_by');
            $t->dropColumn('closed_at');
        });
        Schema::table('card_purchases', fn (Blueprint $t) => $t->dropColumn('amount_mode'));
    }
};
