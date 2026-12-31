<?php

namespace App\Actions;

use App\Models\Member;
use App\Models\Todo;

class ClaimTodo
{
    /** Checked in the update itself, so a stale page never takes a to-do someone else just claimed. */
    public function handle(Todo $todo, Member $member): void
    {
        Todo::whereKey($todo->id)->whereNull('assignee_id')->whereNull('done_at')->update(['assignee_id' => $member->id]);
    }
}
