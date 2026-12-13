<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $roles = [1 => 'Admin', 2 => 'Employer', 3 => 'Job Seeker'];
            $inserted = 0;
            foreach ($roles as $id => $name) {
                $inserted += DB::table('roles')->insertOrIgnore([
                    'id' => $id, 'name' => $name,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if (DB::table('roles')->where('id', $id)->value('name') !== $name) {
                    throw new RuntimeException("Expected role {$id} to be {$name}. Check existing role assignments.");
                }
            }

            // PostgreSQL does not advance the sequence for explicitly assigned IDs.
            if ($inserted && DB::getDriverName() === 'pgsql') {
                DB::statement("SELECT setval(pg_get_serial_sequence('roles', 'id'),
                    GREATEST(nextval(pg_get_serial_sequence('roles', 'id')), (SELECT MAX(id) FROM roles)))");
            }
        });
    }
}
