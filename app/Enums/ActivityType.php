<?php

namespace App\Enums;

enum ActivityType: string
{
    case IdeaAdded = 'idea_added';
    case IdeaStatusChanged = 'idea_status_changed';
    case MemberJoined = 'member_joined';
    case TodoCompleted = 'todo_completed';
    case DeadlineAdded = 'deadline_added';
}
