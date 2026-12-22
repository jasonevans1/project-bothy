<?php

namespace App\Http\Controllers;

use App\Actions\AcceptInvite;
use App\Models\Invite;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InviteController extends Controller
{
    public function show(Request $request, string $token): View|Response
    {
        if (! $request->hasValidRelativeSignature() || ! $this->usable($token)) {
            return $this->invalid();
        }

        return view('auth.link-confirm', [
            'heading' => "You're invited",
            'body' => 'Continue to join the trip.',
        ]);
    }

    public function store(Request $request, AcceptInvite $accept, string $token): View|Response|RedirectResponse
    {
        if (! $request->hasValidRelativeSignature() || ! $accept->handle($token)) {
            return $this->invalid();
        }

        return redirect()->route('trips.show', Invite::where('token_hash', hash('sha256', $token))->firstOrFail()->trip_id);
    }

    private function usable(string $token): bool
    {
        return Invite::where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->exists();
    }

    private function invalid(): Response
    {
        return response()->view('auth.link-invalid', [
            'message' => "This invite link isn't valid, so ask the organizer to resend it",
            'action' => 'Already joined? Log in',
            'actionUrl' => route('login'),
        ], 403);
    }
}
