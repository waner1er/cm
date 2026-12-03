<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Données de développement : un parent admin (admin@admin.com / password)
     * et un profil enfant (PIN 1234), puis le référentiel relu (database/programme/*.yaml)
     * et les lots d'exercices (database/exercices/).
     */
    public function run(): void
    {
        $parent = User::factory()->admin()->create([
            'name' => 'Parent test',
            'email' => 'admin@admin.com',
        ]);

        $parent->children()->create([
            'prenom' => 'Camille',
            'avatar' => 'violet',
            'pin_hash' => '1234',
            'niveau' => 'CM1',
        ]);

        $this->command->call('programme:importer');

        $this->command->call('exercices:importer');
    }
}
