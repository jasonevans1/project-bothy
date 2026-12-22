<?php

namespace App\Http\Controllers;

use App\Actions\ConsumeLoginLink;
use App\Models\LoginToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class LoginLinkController extends Controller
{
    /** Read-only, so email scanners that open the link can't use it up. */
    public function show(Request $request, string $token): Response
    {
        $usable = $request->hasValidRelativeSignature()
            && LoginToken::where('token_hash', hash('sha256', $token))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->whereHas('user.trips')
                ->exists();

        return $usable
            ? response()->view('auth.link-confirm', ['heading' => 'Log in to Bothy', 'body' => 'Press Continue to log in.'])
            : $this->invalid();
    }

    public function store(Request $request, string $token, ConsumeLoginLink $consume): RedirectResponse|Response
    {
        $user = $request->hasValidRelativeSignature() ? $consume->handle($token) : null;

        if (! $user) {
            return $this->invalid();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    private function invalid(): Response
    {
        return response()->view('auth.link-invalid', [
            'message' => 'This link has expired or was already used.',
            'action' => 'Request a new link',
            'actionUrl' => route('login'),
        ], 403);
    }
}
