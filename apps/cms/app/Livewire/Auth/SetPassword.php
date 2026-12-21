<?php

namespace App\Livewire\Auth;

use App\Domain\Identity\Actions\AcceptInvite;
use App\Domain\Identity\InvalidInvite;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The invite link's page (FR-C14), in the sign-in layout: the invitee sets a password and is signed in. A link
 * that is past 48 hours, tampered with, used, or replaced by a newer invite shows the expired message.
 * The signature is checked here rather than by middleware so that message, not a bare 403, is what they see.
 */
#[Layout('components.layouts.auth')]
#[Title('Set your password · Gigastack Technology CMS')]
final class SetPassword extends Component
{
    public const string EXPIRED = 'This link has expired. Ask an Administrator to send a new invite.';

    #[Locked]
    public User $user;

    /** @var array{v: string, expires: string, signature: string} */
    #[Locked]
    public array $link = ['v' => '', 'expires' => '', 'signature' => ''];

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->link = [
            'v' => (string) request()->query('v', ''),
            'expires' => (string) request()->query('expires', ''),
            'signature' => (string) request()->query('signature', ''),
        ];
    }

    public function save(AcceptInvite $accept): void
    {
        if (! $this->linkWorks()) {
            return;
        }

        $this->validate(
            ['password' => ['required', 'string', 'min:12', 'max:255', 'confirmed']],
            [
                'password.required' => 'Use at least 12 characters.',
                'password.min' => 'Use at least 12 characters.',
                'password.confirmed' => 'The passwords don’t match.',
            ],
        );

        try {
            $accept->handle($this->user, (int) $this->link['v'], $this->password);
        } catch (InvalidInvite) {
            $this->reset('password', 'password_confirmation');

            return;
        }

        Auth::login($this->user);
        session()->regenerate();
        $this->user->forceFill(['last_sign_in_at' => now()])->save();

        $this->redirectRoute('dashboard');
    }

    public function render(): View
    {
        return view('livewire.auth.set-password', ['expired' => ! $this->linkWorks(), 'expiredMessage' => self::EXPIRED]);
    }

    /**
     * The link is signed, unexpired, and for the user's open invite.
     */
    private function linkWorks(): bool
    {
        // Laravel signs the query sorted by key (expires, then v), with the signature last.
        $query = ['expires' => $this->link['expires'], 'v' => $this->link['v']];
        ksort($query);
        $signed = Request::create(route('invite.accept', ['user' => $this->user->getKey(), ...$query, 'signature' => $this->link['signature']], absolute: false));

        return URL::hasValidSignature($signed, absolute: false)
            && AcceptInvite::isOpen($this->user->fresh() ?? $this->user, (int) $this->link['v']);
    }
}
