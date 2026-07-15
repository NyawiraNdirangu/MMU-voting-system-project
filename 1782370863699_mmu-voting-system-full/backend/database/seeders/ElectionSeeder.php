<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Student;
use Illuminate\Database\Seeder;

class ElectionSeeder extends Seeder
{
    public function run(): void
    {
        // University-wide top leadership (Section 1.2: "Chairperson and Secretary General")
        $chair = Position::create(['title' => 'Chairperson', 'scope_type' => 'university']);
        Candidate::insert([
            ['position_id' => $chair->id, 'full_name' => 'Aisha Mohammed', 'manifesto' => 'Transparency & student welfare'],
            ['position_id' => $chair->id, 'full_name' => 'Brian Otieno', 'manifesto' => 'Affordable fees & better hostels'],
        ]);

        $secGen = Position::create(['title' => 'Secretary General', 'scope_type' => 'university']);
        Candidate::insert([
            ['position_id' => $secGen->id, 'full_name' => 'Faith Wanjiru', 'manifesto' => 'Stronger faculty-admin liaison'],
            ['position_id' => $secGen->id, 'full_name' => 'Kevin Mutiso', 'manifesto' => 'Digital services for every student'],
        ]);

        // Faculty representatives — one position per faculty (Section 1.6 Scope)
        foreach (['FOBE', 'FAMECO', 'FOSST', 'FOST', 'ENG', 'CIT'] as $faculty) {
            $pos = Position::create([
                'title' => "$faculty Representative",
                'scope_type' => 'faculty',
                'scope_value' => $faculty,
            ]);
            Candidate::insert([
                ['position_id' => $pos->id, 'full_name' => "$faculty Candidate A"],
                ['position_id' => $pos->id, 'full_name' => "$faculty Candidate B"],
            ]);
        }

        // Year representatives (Section 1.6 Scope: "year representatives")
        foreach ([1, 2, 3, 4] as $year) {
            $pos = Position::create([
                'title' => "Year $year Representative",
                'scope_type' => 'year',
                'scope_value' => (string) $year,
            ]);
            Candidate::insert([
                ['position_id' => $pos->id, 'full_name' => "Year $year Candidate A"],
                ['position_id' => $pos->id, 'full_name' => "Year $year Candidate B"],
            ]);
        }

        // A handful of sample eligible students across faculties/years.
        Student::insert([
            ['reg_number' => 'BUS-242-077/2022', 'full_name' => 'Joshua Misati', 'email' => 'jmisati@mmu.ac.ke', 'faculty' => 'FOBE', 'year_of_study' => 3, 'is_eligible' => true, 'created_at' => now(), 'updated_at' => now()],
            ['reg_number' => 'BUS-242-008/2023', 'full_name' => 'Mwadime Kihwa', 'email' => 'mkihwa@mmu.ac.ke', 'faculty' => 'CIT', 'year_of_study' => 2, 'is_eligible' => true, 'created_at' => now(), 'updated_at' => now()],
            ['reg_number' => 'BUS-242-065/2023', 'full_name' => 'Cherise Onyango', 'email' => 'conyango@mmu.ac.ke', 'faculty' => 'FAMECO', 'year_of_study' => 2, 'is_eligible' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
