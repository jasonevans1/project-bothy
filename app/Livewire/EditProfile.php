<?php

namespace App\Livewire;

use App\Enums\MemberColor;
use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditProfile extends Component
{
    #[Locked]
    public Trip $trip;

    public string $name = '';

    public string $color = '';

    public bool $saved = false;

    public function mount(): void
    {
        $member = $this->member();
        $this->name = $member->user->name;
        $this->color = $member->color->value;
    }

    public function save(): void
    {
        $member = $this->member();
        $this->authorize('update', $member);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', Rule::enum(MemberColor::class)],
        ]);

        $member->user->update(['name' => $data['name']]);
        $member->update(['color' => $data['color']]);

        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.edit-profile', ['colors' => MemberColor::cases()]);
    }

    private function member(): Member
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->memberIn($this->trip->id) ?? abort(403);
    }
}
