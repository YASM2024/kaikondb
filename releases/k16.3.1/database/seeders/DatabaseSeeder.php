<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        Profile::query()->firstOrCreate(
            ['user_id' => -1],
            ['show_name' => '未設定', 'description' => '自己紹介文がありません。', 'icon' => 'anonymousIcon.svg'],
        );
        $this->call(TagSeeder::class);
        $this->call(OrderSeeder::class);
        $this->call(FamilySeeder::class);
        $this->call(SpeciesSeeder::class);
        $this->call(MunicipalitySeeder::class);
        $this->call(PrefectureSeeder::class);
        $this->call(LandmarkSeeder::class);
        $this->call(ExpandedPageSeeder::class);
        $this->call(SectionMaintenanceSeeder::class);
        $this->call(LicenseSeeder::class);
    }
}
