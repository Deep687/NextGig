<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL retains the original enum CHECK after changing the column to varchar.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE applications DROP CONSTRAINT IF EXISTS applications_application_status_check');
        }
    }

    public function down(): void
    {
        // The previous pipeline migration already requires statuses outside the legacy set.
    }
};
