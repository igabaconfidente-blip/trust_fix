<?php

namespace Database\Seeders;

use App\Models\ServiceSector;
use Illuminate\Database\Seeder;

class ServiceSectorSeeder extends Seeder
{
    public function run(): void
    {
        $sectors = [
            1 => ['name' => 'Plumbing', 'description' => 'Plumbing installation, repair and maintenance services.', 'is_active' => true],
            2 => ['name' => 'Electrical', 'description' => 'Electrical installation, repair and maintenance services.', 'is_active' => true],
            3 => ['name' => 'Carpentry', 'description' => 'Carpentry and woodwork services.', 'is_active' => true],
            4 => ['name' => 'Painting', 'description' => 'Interior and exterior painting services.', 'is_active' => true],
            5 => ['name' => 'Masonry', 'description' => 'Masonry, brickwork and concrete services.', 'is_active' => true],
        ];

        foreach ($sectors as $id => $sector) {
            ServiceSector::updateOrCreate(['id' => $id], $sector);
        }
    }
}
