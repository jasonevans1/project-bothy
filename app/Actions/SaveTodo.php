<?php

namespace App\Actions;

use App\Models\Member;
use App\Models\Todo;
use App\Models\Trip;

class SaveTodo
{
    /**
     * Creates the to-do, or updates $todo when given. The caller validates and authorizes.
     *
     * @param  array{title: string, notes: ?string, assignee_id: ?int, due_on: ?string, idea_id: ?int, status_block_id?: ?int}  $data
     */
    public function handle(Trip $trip, Member $actor, array $data, ?Todo $todo = null): Todo
    {
        if ($todo === null) {
            $todo = $trip->todos()->make();
            $todo->creator()->associate($actor);
        }

        $todo->fill($data)->save();

        return $todo;
    }
}
