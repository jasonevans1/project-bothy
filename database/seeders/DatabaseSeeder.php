<?php

namespace Database\Seeders;

use App\Enums\IdeaCategory;
use App\Enums\MemberColor;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Todo;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Local dev data: the production seed plus four members, ideas and votes. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || Trip::exists()) {
            $this->command->warn('Skipped: dev data needs an empty, non-production database (migrate:fresh --seed).');

            return;
        }

        config(['app.organizer_email' => 'jason@example.test']);
        $this->call(ProductionTripSeeder::class);

        $trip = Trip::sole();
        $members = [$trip->members()->sole()];

        foreach (['Tamara' => MemberColor::Pink, 'Matt' => MemberColor::Green, 'Sarah' => MemberColor::Amber, 'Megan' => MemberColor::Violet] as $name => $color) {
            $members[] = Member::factory()->for($trip)
                ->for(User::factory()->state(['name' => $name, 'email' => strtolower($name).'@example.test']))
                ->create(['color' => $color]);
        }

        foreach ($members as $member) {
            Todo::factory()->for($trip)->for($members[0], 'creator')->for($member, 'assignee')
                ->create(['title' => 'Check passport expiry date']);
        }

        // Scores are in member order: Jason, Tamara, Matt, Sarah, Megan. Null means not voted.
        $ideas = [
            ['Old Course', IdeaCategory::Golf, 'St Andrews', [3, 0, 3, 0, 0]], // split
            ['Kingsbarns', IdeaCategory::Golf, 'St Andrews', [3, 0, 3, 0, 0]], // split
            ['Edinburgh Castle', IdeaCategory::Sight, 'Edinburgh', [3, 3, 2, 3, 2]], // together
            ["Arthur's Seat", IdeaCategory::Activity, 'Edinburgh', [2, 1, 3, 1, 2]], // undecided: all voted
            ['St Andrews Cathedral ruins', IdeaCategory::Sight, 'St Andrews', [2, 3, null, 2, 2]], // undecided: one vote missing
            ['Fife distillery tour', IdeaCategory::Distillery, 'Fife', [3, null, 2, 0, null]],
            ['St Andrews seafood dinner', IdeaCategory::Restaurant, 'St Andrews', [null, 3, null, null, 3]],
            ['Fife coastal villages', IdeaCategory::DayTrip, 'Fife', [null, 2, null, null, null]],
            ['Guinness Storehouse', IdeaCategory::Activity, 'Dublin', [null, null, null, null, null]],
            ['Trinity College / Book of Kells', IdeaCategory::Sight, 'Dublin', [null, null, null, null, null]],
        ];

        foreach ($ideas as $i => [$title, $category, $region, $scores]) {
            $idea = Idea::factory()->for($trip)->for($members[$i % 5], 'creator')
                ->create(compact('title', 'category', 'region'));

            foreach ($scores as $m => $score) {
                if ($score !== null) {
                    $idea->votes()->create(['member_id' => $members[$m]->id, 'score' => $score]);
                }
            }
        }
    }
}
