<?php

namespace App\Livewire\Concerns;

use App\Domain\Identity\Actions\ConfirmPassword;
use App\Domain\Identity\Actions\TooManyPasswordConfirmations;
use App\Models\User;
use Livewire\Attributes\Locked;
use LogicException;
use ReflectionMethod;

/**
 * Holds a role or access change behind "Confirm it’s you" (reference/cms user-edit), at most once every
 * 15 minutes. A public action calls withPasswordConfirmed('protectedMethod', ...$arguments); the change
 * runs at once if the password is fresh, otherwise after <x-ui.reauth-dialog /> confirms it.
 *
 * The held method must not be public: the browser can call public methods directly, around the check.
 */
trait ConfirmsPassword
{
    public string $confirmablePassword = '';

    /** @var array{0: string, 1: list<mixed>}|null */
    #[Locked]
    public ?array $pendingConfirmation = null;

    protected function withPasswordConfirmed(string $method, mixed ...$arguments): void
    {
        if ((new ReflectionMethod($this, $method))->isPublic()) {
            throw new LogicException("[{$method}] must not be public: the browser could call it without confirming.");
        }

        if (ConfirmPassword::isFresh()) {
            $this->{$method}(...$arguments);

            return;
        }

        $this->pendingConfirmation = [$method, array_values($arguments)];
        $this->confirmablePassword = '';
        $this->resetErrorBag('confirmablePassword');
        $this->dispatch('open-reauth');
    }

    public function confirmPassword(ConfirmPassword $confirm): void
    {
        if ($this->pendingConfirmation === null) {
            return;
        }

        if ($this->confirmablePassword === '') {
            $this->failPasswordConfirmation('Enter your password.');

            return;
        }

        /** @var User $user */
        $user = auth()->user();

        try {
            $confirmed = $confirm($user, $this->confirmablePassword, (string) request()->ip());
        } catch (TooManyPasswordConfirmations) {
            $this->failPasswordConfirmation('Too many attempts. Try again in a minute.');

            return;
        }

        if (! $confirmed) {
            $this->failPasswordConfirmation('That password isn’t right. Try again.');

            return;
        }

        [$method, $arguments] = $this->pendingConfirmation;
        $this->pendingConfirmation = null;
        $this->confirmablePassword = '';
        $this->resetErrorBag('confirmablePassword');
        $this->dispatch('close-reauth');
        $this->{$method}(...$arguments);
    }

    public function cancelPasswordConfirmation(): void
    {
        $this->pendingConfirmation = null;
        $this->confirmablePassword = '';
        $this->resetErrorBag('confirmablePassword');
    }

    private function failPasswordConfirmation(string $message): void
    {
        $this->confirmablePassword = '';
        $this->resetErrorBag('confirmablePassword');
        $this->addError('confirmablePassword', $message);
        $this->dispatch('reauth-failed');
    }
}
