<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserRoleSeeder extends Seeder
{
    /**
     * Membuat 2 akun demo resmi untuk CinemaTrack:
     * 1. admin@cinematrack.id      (role: admin     — Admin Data Admission, full CRUD)
     * 2. manajemen@cinematrack.id  (role: manajemen — Manajemen, read-only pemantauan)
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin@cinematrack.id'],
            [
                'name' => 'Admin Data Admission',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
            ]
        );

        User::updateOrCreate(
            ['username' => 'manajemen@cinematrack.id'],
            [
                'name' => 'Manajemen Eksekutif',
                'password' => 'password',
                'role' => User::ROLE_MANAJEMEN,
            ]
        );
    }
}
