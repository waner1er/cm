<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Données de développement : un parent admin (test@example.com / password)
     * et un profil enfant (PIN 1234).
     */
    public function run(): void
    {
        $parent = User::factory()->admin()->create([
            'name' => 'Parent test',
            'email' => 'test@example.com',
        ]);

        $parent->children()->create([
            'prenom' => 'Camille',
            'avatar' => 'violet',
            'pin_hash' => '1234',
            'niveau' => 'CM1',
        ]);
    }
}
