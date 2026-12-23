<?php

namespace App\Actions;

use App\Models\Idea;

class DeleteIdea
{
    public function handle(Idea $idea): void
    {
        // ponytail: soft delete only; the photo file stays so a restore can bring it back. Purge with the row if ever force-deleted.
        $idea->delete();
    }
}
