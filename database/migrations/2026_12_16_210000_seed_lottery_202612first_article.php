<?php

use Database\Seeders\Lottery202612FirstSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new Lottery202612FirstSeeder())->run();
    }

    public function down(): void
    {
        // Intentionally preserve seeded lottery results and article records.
    }
};
