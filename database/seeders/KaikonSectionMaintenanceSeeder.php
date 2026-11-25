<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SectionMaintenance;
use App\Support\SectionMaintenanceGate;

class KaikonSectionMaintenanceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SectionMaintenanceGate::SECTIONS as $section) {
            SectionMaintenance::query()->firstOrCreate(
                ['section' => $section],
                ['enabled' => false]
            );
        }

        SectionMaintenanceGate::clearCache();
    }
}
