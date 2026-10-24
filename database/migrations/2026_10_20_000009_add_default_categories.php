<?php

use App\Services\Finance\DefaultCategories;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('workspaces')->orderBy('id')->eachById(function ($workspace): void {
            app(DefaultCategories::class)->ensure($workspace->id);
        });
    }

    public function down(): void
    {
        // Preserve categories: they may already be attached to financial history.
    }
};
