<?php

use Database\Seeders\SyncLocalArticlesToProductionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new SyncLocalArticlesToProductionSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep synced editorial articles, plans, and revisions intact.
    }
};
