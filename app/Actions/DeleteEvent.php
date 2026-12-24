<?php

namespace App\Actions;

use App\Models\Event;

class DeleteEvent
{
    /** Feed entries stay: their wording comes from saved meta, not the event. */
    public function handle(Event $event): void
    {
        $event->delete();
    }
}
