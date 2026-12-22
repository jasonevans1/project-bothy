<?php

namespace App\Livewire;

use App\Actions\RemoveMember;
use App\Actions\RevokeInvite;
use App\Actions\SendInvite;
use App\Models\Invite;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ManageMembers extends Component
{
    #[Locked]
    public Trip $trip;

    public string $name = '';

    public string $email = '';

    public function mount(): void
    {
        $this->authorize('update', $this->trip);
    }

    public function invite(SendInvite $sendInvite): void
    {
        $this->authorize('update', $this->trip);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $sendInvite->handle($this->trip, $user->memberIn($this->trip->id) ?? abort(403), $data['name'], $data['email']);

        $this->reset('name', 'email');
    }

    public function resend(SendInvite $sendInvite, int $id): void
    {
        $this->authorize('update', $this->trip);
        $invite = $this->pendingInvite($id);

        /** @var User $user */
        $user = Auth::user();
        $sendInvite->handle($this->trip, $user->memberIn($this->trip->id) ?? abort(403), $invite->name, $invite->email);
    }

    public function revoke(RevokeInvite $revokeInvite, int $id): void
    {
        $this->authorize('update', $this->trip);
        $revokeInvite->handle($this->pendingInvite($id));
    }

    public function removeMember(RemoveMember $removeMember, int $id): void
    {
        $this->authorize('update', $this->trip);
        $member = $this->trip->members()->findOrFail($id);
        $this->authorize('delete', $member);
        $removeMember->handle($member);
    }

    public function render(): View
    {
        return view('livewire.manage-members', [
            'members' => $this->trip->members()->with('user')->get(),
            'invites' => $this->trip->invites()->whereNull('accepted_at')->get(),
            'currentId' => Auth::user()?->memberIn($this->trip->id)?->id,
        ]);
    }

    private function pendingInvite(int $id): Invite
    {
        return $this->trip->invites()->whereNull('accepted_at')->findOrFail($id);
    }
}
