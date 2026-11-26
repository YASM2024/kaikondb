<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(TagSeeder::class);
        $this->call(OrderSeeder::class);
        $this->call(FamilySeeder::class);
        $this->call(SpeciesSeeder::class);
        $this->call(JournalSeeder::class);
        $this->call(MunicipalitySeeder::class);
        $this->call(PrefectureSeeder::class);
        $this->call(LandmarkSeeder::class);
        $this->call(ExpandedPageSeeder::class);
        $this->call(SectionMaintenanceSeeder::class);
        $this->call(LicenseSeeder::class);
        $this->call(SpecimenTestSeeder::class);
    }
}
