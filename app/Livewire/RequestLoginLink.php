<?php

namespace App\Livewire;

use App\Actions\SendLoginLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class RequestLoginLink extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->email = Str::lower(trim($this->email));
        $this->validate(['email' => ['required', 'email', 'max:255']]);

        $email = $this->email;
        $keys = ['login-link:email:'.hash('sha256', $email) => 5, 'login-link:ip:'.request()->ip() => 20];

        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'email' => "Too many requests, try again in {$minutes} minutes.",
                ]);
            }
        }

        foreach (array_keys($keys) as $key) {
            RateLimiter::increment($key, 15 * 60);
        }

        defer(fn () => app(SendLoginLink::class)->handle($email));

        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.request-login-link');
    }
}
