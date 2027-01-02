<?php

use Database\Seeders\ScheduleUnscheduledArticles2027Seeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new ScheduleUnscheduledArticles2027Seeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep scheduled editorial dates intact.
    }
};
