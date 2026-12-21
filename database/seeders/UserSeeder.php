<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Contraseñas aleatorias que cumplen la política IAM-05
     * (mín. 12, letras, mayúsculas/minúsculas, números). Cámbialas tras el primer acceso.
     */
    public function run(): void
    {
        $users = [
            // [email, nombre, contraseña, super admin]
            ['sistemas@daryza.com', 'Sistemas Daryza', 'vmR@D7zf5X%Ue53Ht', true],
            ['javila@daryza.com', 'J. Avila', 'ZYmi+&B28baJepB77', true],
            ['rsalas@daryza.com', 'R. Salas', '6^MXEQ^mu9v7Cdq2o', false],
            ['kmeza@daryza.com', 'K. Meza', '9t2%9&RTRh9duGnxL', false],
            ['lprado@daryza.com', 'L. Prado', 'AG3v*aHFbA36s+ic4', false],
            ['alexander@playgrouplatam.com', 'Alexander', 'p8s$Hg54MBgRt3Vk%', false],
            ['dilan@playgrouplatam.com', 'Dilan', '3!qgJs53Z_5hpMTDq', false],
        ];

        foreach ($users as [$email, $name, $password, $isSuperAdmin]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'is_super_admin' => $isSuperAdmin,
                ]
            );
        }
    }
}
