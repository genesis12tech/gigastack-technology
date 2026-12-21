<?php

namespace App\Livewire\Leads;

use App\Domain\Leads\Actions\MarkLeadRead;
use App\Domain\Leads\Actions\UpdateLead;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Lead detail (reference/cms lead-detail; saving, saved, error and email-notice states; FR-C12). Save
 * changes sets the status and appends the note. A failed save keeps what was typed and offers Retry with
 * the same key, so the note is never added twice.
 */
#[Layout('components.layouts.admin')]
class LeadDetail extends Component
{
    #[Locked]
    public Lead $lead;

    public string $status = '';

    public string $note = '';

    #[Locked]
    public string $clientKey = '';

    public bool $saveFailed = false;

    public function mount(Lead $lead, MarkLeadRead $markRead): void
    {
        $this->authorize('view', $lead);
        $this->lead = $lead;
        $this->status = $lead->status->value;
        $this->clientKey = (string) Str::ulid();
        $markRead->handle($lead);
    }

    public function save(UpdateLead $update): void
    {
        $this->authorize('update', $this->lead);
        $status = LeadStatus::tryFrom($this->status) ?? $this->lead->status;

        /** @var User $user */
        $user = auth()->user();

        try {
            $update->handle($this->lead, $status, $this->note, $this->clientKey, $user);
        } catch (Throwable $e) {
            report($e);
            $this->saveFailed = true;

            return;
        }

        $this->saveFailed = false;
        $this->note = '';
        $this->clientKey = (string) Str::ulid();
        $this->lead->refresh();
        $this->dispatch('toast', message: 'Lead updated');
    }

    public function render(): View
    {
        $this->authorize('view', $this->lead);

        return view('livewire.leads.lead-detail', [
            'notes' => $this->lead->notes()->reorder()->with('author')->orderByDesc('created_at')->orderByDesc('id')->get(),
            'statuses' => LeadStatus::options(),
        ])->title($this->lead->reference.' · Leads · Gigastack Technology CMS');
    }
}
