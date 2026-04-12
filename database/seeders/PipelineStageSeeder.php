<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PipelineStage;

class PipelineStageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stages = [
            [
                'name' => 'Prospect',
                'description' => 'New leads that need qualification',
                'position' => 1,
                'color' => '#3B82F6', // Blue
            ],
            [
                'name' => 'Qualified',
                'description' => 'Leads that meet our criteria',
                'position' => 2,
                'color' => '#10B981', // Green
            ],
            [
                'name' => 'Negotiation',
                'description' => 'Active discussions ongoing',
                'position' => 3,
                'color' => '#F59E0B', // Amber
            ],
            [
                'name' => 'Converted',
                'description' => 'Converted to customer',
                'position' => 4,
                'color' => '#8B5CF6', // Purple
            ],
            [
                'name' => 'Lost',
                'description' => 'Lost opportunity',
                'position' => 5,
                'color' => '#EF4444', // Red
            ],
        ];

        foreach ($stages as $stage) {
            PipelineStage::create($stage);
        }

        echo "✅ Pipeline stages created!\n";
    }
}
