<?php

namespace Database\Seeders;

use App\Enums\BlockStatus;
use App\Enums\EventType;
use App\Enums\MemberColor;
use App\Enums\MemberRole;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * First deploy: the trip, its organizer and the starting content.
 * Does nothing once any trip exists, so it never undoes later edits.
 */
class ProductionTripSeeder extends Seeder
{
    public function run(): void
    {
        if (Trip::exists()) {
            return;
        }

        $email = config('app.organizer_email');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Set ORGANIZER_EMAIL to a valid email address before seeding.');
        }

        DB::transaction(fn () => $this->seed(strtolower($email)));
    }

    private function seed(string $email): void
    {
        $trip = Trip::create([
            'name' => 'Scotland 2028',
            'description' => 'Golf in St Andrews, time in Edinburgh, and maybe a short Dublin leg.',
            'dates_tbd_label' => 'Summer 2028, dates TBD',
            'timezone' => 'Europe/London',
            'planning_timezone' => 'America/Chicago',
        ]);

        $jason = new Member(['color' => MemberColor::Blue]);
        $jason->role = MemberRole::Organizer;
        $jason->user()->associate(User::firstOrCreate(['email' => $email], ['name' => 'Jason']));
        $trip->members()->save($jason);

        $blocks = [
            ['Golf package (East Sands Golf Co)', BlockStatus::UnderReview, 'Proposal received Dec 9, 2026'],
            ['Trip dates', BlockStatus::InProgress, 'Golf block Jul 17–21, 2028'],
            ['Edinburgh hotel', BlockStatus::NotStarted, 'Booked separately from golf'],
            ['Dublin leg', BlockStatus::NotStarted, '1–2 days, no golf; still deciding'],
            ['Flights', BlockStatus::NotStarted, null],
            ['Travel insurance', BlockStatus::InProgress, 'Researching'],
        ];

        foreach ($blocks as $position => [$title, $status, $note]) {
            $trip->statusBlocks()->create(compact('title', 'status', 'note', 'position'));
        }

        $events = [
            [EventType::Window, '2027-09-01', 'Old Course advance reservations open', 'Approximate date; verify.'],
            [EventType::Deadline, '2027-07-15', 'Book Kingsbarns tee time if not in package', 'Approximate, 9–12 months out; verify.'],
            [EventType::Trip, '2028-07-17', 'St Andrews golf block starts', null],
            [EventType::Trip, '2028-07-21', 'Final round: Kingsbarns, then transfer to Edinburgh', null],
        ];

        foreach ($events as [$type, $date, $title, $notes]) {
            $event = $trip->events()->make(compact('type', 'date', 'title', 'notes'));
            $event->creator()->associate($jason)->save();
        }

        $todos = [
            ['Review East Sands proposal and send questions', $jason->id],
            ['Confirm final trip dates', $jason->id],
            ['Share golf course list with Matt', $jason->id],
            ['Decide on the Dublin leg', null],
        ];

        foreach ($todos as [$title, $assignee_id]) {
            $todo = $trip->todos()->make(compact('title', 'assignee_id'));
            $todo->creator()->associate($jason)->save();
        }
    }
}
