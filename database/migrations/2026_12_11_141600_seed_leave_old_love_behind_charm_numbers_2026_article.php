<?php

use Database\Seeders\LeaveOldLoveBehindCharmNumbers2026ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new LeaveOldLoveBehindCharmNumbers2026ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep article record intact.
    }
};
