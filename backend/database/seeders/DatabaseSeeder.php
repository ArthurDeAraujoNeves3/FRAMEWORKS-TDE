<?php

namespace Database\Seeders;

use App\Enums\City;
use App\Enums\Position;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Cria o primeiro administrador (coordenação geral).
     * Em ambiente local também popula dados de demonstração.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => config('bloom.admin.email')],
            [
                'name' => config('bloom.admin.name'),
                'password' => config('bloom.admin.password'),
                'position' => Position::GeneralCoordination,
                'unit' => City::Crato,
                'status' => UserStatus::Active,
            ],
        );

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
