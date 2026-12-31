<?php

namespace App\Actions;

use App\Enums\BlockStatus;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Todo;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function handle(Member $member): void
    {
        DB::transaction(function () use ($member): void {
            Todo::where('assignee_id', $member->id)->whereNull('done_at')->update(['assignee_id' => null]);
            StatusBlock::where('owner_member_id', $member->id)->where('status', '!=', BlockStatus::Done)->update(['owner_member_id' => null]);
            $member->delete();
        });
    }
}
