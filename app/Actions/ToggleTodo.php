<?php

namespace App\Actions;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Member;
use App\Models\Todo;
use Illuminate\Support\Facades\DB;

class ToggleTodo
{
    public function handle(Todo $todo, Member $actor, bool $done): Todo
    {
        if (($todo->done_at !== null) === $done) {
            return $todo;
        }

        DB::transaction(function () use ($todo, $actor, $done): void {
            if (! $done) {
                $todo->done_at = null;
                $todo->completer()->dissociate();
                $todo->save();

                Activity::whereMorphedTo('subject', $todo)->where('type', ActivityType::TodoCompleted)->delete();

                return;
            }

            $todo->done_at = now();
            $todo->completer()->associate($actor);
            $todo->save();

            $activity = $todo->trip->activities()->make([
                'member_id' => $actor->id,
                'type' => ActivityType::TodoCompleted,
                'meta' => ['title' => $todo->title],
            ]);
            $activity->subject()->associate($todo);
            $activity->save();
        });

        return $todo;
    }
}
