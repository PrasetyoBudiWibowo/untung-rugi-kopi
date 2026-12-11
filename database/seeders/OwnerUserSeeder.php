<?php

namespace Database\Seeders;

use App\Models\UserModels;
use Illuminate\Database\Seeder;

class OwnerUserSeeder extends Seeder
{
    public function run(): void
    {
        UserModels::updateOrCreate(
            ['email' => 'pemilik@untungrugikopi.test'],
            [
                'name' => 'Pemilik Kedai',
                'password' => 'password123',
            ]
        );
    }
}