<?php

namespace Tests\Feature;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_preserves_existing_roles_and_supports_registration(): void
    {
        DB::table('roles')->insert(['id' => 8, 'name' => 'Custom']);
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseHas('roles', ['id' => 8, 'name' => 'Custom']);
        $this->post('/register/store-role', ['role_id' => 3]);
        $this->post('/register-2/register', [
            'full_name' => 'Example User',
            'email' => 'example@example.test',
            'password' => 'example-password',
            'password_confirmation' => 'example-password',
        ])->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['role_id' => 3, 'email' => 'example@example.test']);
    }

    public function test_conflicting_roles_are_never_reassigned(): void
    {
        DB::table('roles')->insert(['id' => 2, 'name' => 'Custom']);
        try {
            $this->seed(RoleSeeder::class);
            $this->fail('Expected a role conflict');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Expected role 2', $exception->getMessage());
        }
        $this->assertDatabaseCount('roles', 1);
        $this->assertDatabaseHas('roles', ['id' => 2, 'name' => 'Custom']);
    }
}
