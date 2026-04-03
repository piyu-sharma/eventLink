<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\SubActivity;
use Illuminate\Database\Seeder;

class SubActivitySeeder extends Seeder
{
    public function run(): void
    {
        $subActivities = [
            // Networking
            '🤝 Networking' => [
                ['name' => 'Mingle / open networking', 'sequence' => 1],
                ['name' => 'Speed networking', 'sequence' => 2],
                ['name' => 'Table rotations', 'sequence' => 3],
                ['name' => 'Icebreaker games', 'sequence' => 4],
                ['name' => 'Cocktail reception', 'sequence' => 5],
            ],
            // Education
            '🎓 Education' => [
                ['name' => 'Keynote / panel / fireside', 'sequence' => 1],
                ['name' => 'Workshop / masterclass', 'sequence' => 2],
                ['name' => 'Roundtable / discussion', 'sequence' => 3],
                ['name' => 'Poster sessions', 'sequence' => 4],
                ['name' => 'Trivia / quiz', 'sequence' => 5],
            ],
            // Expos / Trade Shows
            '🏬 Expos / Trade Shows' => [
                ['name' => 'Booths / expo floor', 'sequence' => 1],
                ['name' => 'Demo stations', 'sequence' => 2],
                ['name' => 'Business matching', 'sequence' => 3],
                ['name' => 'Pop-up activations', 'sequence' => 4],
                ['name' => 'Networking lounges', 'sequence' => 5],
            ],
            // Competitions
            '🏆 Competitions' => [
                ['name' => 'Pitch contests', 'sequence' => 1],
                ['name' => 'Hackathon', 'sequence' => 2],
                ['name' => 'Game challenges', 'sequence' => 3],
                ['name' => 'Debates', 'sequence' => 4],
            ],
            // Social / Lifestyle
            '🥂 Social / Lifestyle' => [
                ['name' => 'Dinner / banquet / party', 'sequence' => 1],
                ['name' => 'Award ceremony', 'sequence' => 2],
                ['name' => 'Cultural show', 'sequence' => 3],
                ['name' => 'Live band / DJ / show', 'sequence' => 4],
                ['name' => 'Talent showcase', 'sequence' => 5],
            ],
            // Hybrid / Digital
            '🌐 Hybrid / Digital' => [
                ['name' => 'Live-stream panels', 'sequence' => 1],
                ['name' => 'Virtual breakout rooms', 'sequence' => 2],
                ['name' => 'Polling / Q&A apps', 'sequence' => 3],
                ['name' => 'Hybrid networking', 'sequence' => 4],
            ],
        ];

        foreach ($subActivities as $activityName => $items) {
            $activity = Activity::where('name', $activityName)->first();

            if ($activity) {
                foreach ($items as $item) {
                    SubActivity::firstOrCreate(
                        ['name' => $item['name'], 'activity_id' => $activity->id],
                        [
                            'activity_id' => $activity->id,
                            'name' => $item['name'],
                            'sequence' => $item['sequence'],
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
