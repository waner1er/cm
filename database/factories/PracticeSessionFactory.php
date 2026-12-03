<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\PracticeSession;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeSession>
 */
class PracticeSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'child_id' => Child::factory(),
            'subject_id' => Subject::factory(),
            'mode' => 'libre',
            'exercices' => [],
            'debut' => now(),
        ];
    }
}
