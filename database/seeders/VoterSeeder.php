<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class VoterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $voterRole = Role::firstOrCreate([
            'name' => 'voter',
            'guard_name' => 'web',
        ]);

        $hashedPassword = Hash::make('password');
        $faker = fake('id_ID');

        DB::transaction(function () use ($voterRole, $hashedPassword, $faker) {
            for ($i = 1; $i <= 500; $i++) {
                $name = $faker->name();
                $email = 'voter' . $i . '_' . uniqid() . '@example.com';

                $user = User::create([
                    'email' => $email,
                    'password' => $hashedPassword,
                ]);

                $user->assignRole($voterRole);

                $user->voter()->create([
                    'name' => $name,
                ]);
            }
        });
    }
}
