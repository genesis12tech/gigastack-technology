<?php

namespace Tests\Support\Livewire;

use App\Livewire\Concerns\ConfirmsPassword;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Stands in for the User edit screen (C6) until it exists: a role change held behind password
 * re-confirmation, as reference/cms user-edit does it.
 */
#[Layout('components.layouts.admin')]
final class RoleChangeStandIn extends Component
{
    use ConfirmsPassword;

    public string $role = 'content_editor';

    public int $changes = 0;

    public function changeRole(string $role): void
    {
        $this->withPasswordConfirmed('applyRole', $role);
    }

    public function sneakPublic(): void
    {
        $this->withPasswordConfirmed('changeRole', 'administrator');
    }

    protected function applyRole(string $role): void
    {
        $this->role = $role;
        $this->changes++;
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <p id="role">Role: {{ $role }}</p>
                <button type="button" class="btn btn-primary" id="make-admin" wire:click="changeRole('administrator')">Make Administrator</button>
                <x-ui.reauth-dialog />
            </div>
            BLADE;
    }
}
