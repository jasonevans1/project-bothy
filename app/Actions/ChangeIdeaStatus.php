<?php

namespace App\Actions;

use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class ChangeIdeaStatus
{
    public function handle(Idea $idea, Member $by, IdeaStatus $to): void
    {
        if ($idea->status === $to) {
            return;
        }

        DB::transaction(function () use ($idea, $by, $to): void {
            $from = $idea->status;
            $idea->status = $to;

            if (in_array($to, [IdeaStatus::Proposed, IdeaStatus::Shortlisted], true)) {
                $idea->decided_by = null;
                $idea->decided_at = null;
            } elseif ($to !== IdeaStatus::Booked || $idea->decided_at === null) {
                $idea->decided_by = $by->id;
                $idea->decided_at = now();
            }

            $idea->save();

            $activity = $idea->trip->activities()->make([
                'member_id' => $by->id,
                'type' => ActivityType::IdeaStatusChanged,
                'meta' => ['title' => $idea->title, 'from' => $from->value, 'to' => $to->value],
            ]);
            $activity->subject()->associate($idea);
            $activity->save();
        });
    }
}
