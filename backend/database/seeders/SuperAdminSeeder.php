<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// First Super admin (DEC-082). No password is stored (the repository is public): the owner
// sets one with "Forgot password" once email works (B11), or the installer follows
// DEPLOYMENT.md §2.9 to set a one-time password hash in phpMyAdmin.
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->updateOrInsert(['email' => 'admin@masakigreenrealty.co.tz'], [
            'name' => 'Super Admin',
            'role' => 'super_admin',
            'status' => 'active',
            'password' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
