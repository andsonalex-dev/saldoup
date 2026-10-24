<?php

namespace App\Repositories\Finance;

use Illuminate\Support\Facades\DB;

class DefaultCategoriesRepository
{
    public function upsertCategory(int $workspaceId, string $name)
    {
        return DB::table('categories')->upsert([
            ['workspace_id' => $workspaceId, 'name' => $name, 'created_at' => now(), 'updated_at' => now()],
        ], ['workspace_id', 'name'], ['name']);
    }
}
