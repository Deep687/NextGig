<?php

namespace Database\Seeders;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RenderSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if (! config('app.seed_demo')) {
            return;
        }

        DB::transaction(function () {
            // Serialize the empty-table check across concurrent Render starts.
            DB::table('roles')->where('id', 2)->lockForUpdate()->first();
            if (JobListing::exists()) {
                return;
            }

            // Only a fresh installation should get the public demo logins.
            $this->call(User::exists() ? SampleJobSeeder::class : DemoSeeder::class);
        });
    }
}
