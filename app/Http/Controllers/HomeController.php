<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        /** @var User $user */
        $user = $request->user();
        $trips = $user->trips()->get();

        abort_if($trips->isEmpty(), 403);

        if ($trips->count() === 1) {
            return redirect()->route('trips.show', $trips->first());
        }

        return view('trips.index', ['trips' => $trips]);
    }
}
