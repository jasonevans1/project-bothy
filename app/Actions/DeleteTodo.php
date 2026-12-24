<?php

namespace App\Actions;

use App\Models\Todo;

class DeleteTodo
{
    /** Feed entries stay: their wording comes from saved meta, not the to-do. */
    public function handle(Todo $todo): void
    {
        $todo->delete();
    }
}
