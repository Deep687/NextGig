<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RenderSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Never add public demo logins to a database with existing accounts.
        if (! config('app.seed_demo') || User::exists()) {
            return;
        }

        DB::transaction(fn () => $this->call(DemoSeeder::class));
    }
}
