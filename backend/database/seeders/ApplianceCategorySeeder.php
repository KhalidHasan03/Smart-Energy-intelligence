<?php

namespace Database\Seeders;

use App\Models\ApplianceCategory;
use Illuminate\Database\Seeder;

class ApplianceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Lighting', 'slug' => 'lighting', 'icon' => 'lightbulb', 'color' => '#f59e0b'],
            ['name' => 'Cooling', 'slug' => 'cooling', 'icon' => 'snowflake', 'color' => '#3b82f6'],
            ['name' => 'Heating', 'slug' => 'heating', 'icon' => 'flame', 'color' => '#ef4444'],
            ['name' => 'Kitchen', 'slug' => 'kitchen', 'icon' => 'utensils', 'color' => '#10b981'],
            ['name' => 'Entertainment', 'slug' => 'entertainment', 'icon' => 'tv', 'color' => '#8b5cf6'],
            ['name' => 'Laundry', 'slug' => 'laundry', 'icon' => 'shirt', 'color' => '#06b6d4'],
            ['name' => 'Computing & Office', 'slug' => 'computing-office', 'icon' => 'laptop', 'color' => '#6366f1'],
            ['name' => 'Other', 'slug' => 'other', 'icon' => 'plug', 'color' => '#6b7280'],
        ];

        foreach ($categories as $category) {
            ApplianceCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category,
            );
        }
    }
}
