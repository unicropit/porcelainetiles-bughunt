<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** The Unicrop web team's admin login. Created once; a password or role changed in the admin is never overwritten. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'unicropweb@gmil.com'],
            ['name' => 'Unicrop Web', 'password' => 'unicropweb123', 'role' => User::ROLE_ADMIN, 'is_active' => true],
        );
    }
}
