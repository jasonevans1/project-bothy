<?php

namespace App\Actions;

use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Models\Member;
use App\Models\Trip;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SaveIdea
{
    /**
     * Creates the idea, or updates $idea when given. The caller validates and authorizes.
     *
     * @param  array<string, mixed>  $data  validated fillable fields
     */
    public function handle(Trip $trip, Member $by, array $data, ?UploadedFile $photo = null, bool $removePhoto = false, ?Idea $idea = null): Idea
    {
        $disk = config()->string('filesystems.photos');
        $oldPath = $idea?->image_path;

        if ($photo !== null) {
            $data['image_path'] = $photo->store('ideas', $disk);
        } elseif ($removePhoto) {
            $data['image_path'] = null;
        }

        $idea = DB::transaction(function () use ($trip, $by, $data, $idea): Idea {
            if ($idea !== null) {
                $idea->update($data);

                return $idea;
            }

            $idea = $trip->ideas()->make($data);
            $idea->created_by = $by->id;
            $idea->status = IdeaStatus::Proposed;
            $idea->save();

            $activity = $trip->activities()->make([
                'member_id' => $by->id,
                'type' => ActivityType::IdeaAdded,
                'meta' => ['title' => $idea->title],
            ]);
            $activity->subject()->associate($idea);
            $activity->save();

            return $idea;
        });

        // Only after the write, so a failed save never loses the current photo.
        if ($oldPath !== null && $oldPath !== $idea->image_path) {
            Storage::disk($disk)->delete($oldPath);
        }

        return $idea;
    }
}
