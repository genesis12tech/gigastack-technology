<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Leads\Enums\LeadStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\ViewException;

/**
 * C2 step 3: cards, tables, pagination, status pills, empty states and skeletons render the reference/cms
 * markup (pages list, lead inbox, lead inbox loading, list empty, page editor).
 */
function pagesOf(int $total, int $page, int $perPage = 10): LengthAwarePaginator
{
    return new LengthAwarePaginator(range(1, min($perPage, max(0, $total - ($page - 1) * $perPage))), $total, $perPage, $page);
}

describe('card', function () {
    it('is a plain card by default', function () {
        $this->blade('<x-ui.card>Body</x-ui.card>')
            ->assertSee('<section class="card">Body</section>', false);
    });

    it('is a padded editor section with a heading and the allowed count', function () {
        $this->blade('<x-ui.card title="What you get" note="(4–6)">Items</x-ui.card>')
            ->assertSee('<section class="card card-pad field-group"><div class="field-group-head"><h2 class="h4">What you get <span class="optional">(4–6)</span></h2></div>Items</section>', false);
    });
});

describe('table', function () {
    it('renders headings and a hidden Actions heading for screen readers', function () {
        $this->blade('<x-ui.table :columns="[\'Title\', \'Type\', \'Status\']" actions><tr><td>Homepage</td></tr></x-ui.table>')
            ->assertSee('<table class="table"><thead><tr><th>Title</th><th>Type</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody><tr><td>Homepage</td></tr></tbody></table>', false);
    });

    it('shows the empty row across every column', function () {
        $this->blade('<x-ui.table :columns="[\'Title\', \'Type\', \'Status\', \'Last updated\']" actions empty="No pages match these filters." :is-empty="true" />')
            ->assertSee('<tbody><tr class="empty-row"><td colspan="5">No pages match these filters.</td></tr></tbody>', false);
    });

    it('shows skeleton rows while loading, announced once', function () {
        $this->blade('<x-ui.table :columns="[\'Lead\', \'Name\', \'Service\']" actions loading="Loading leads…" :skeleton-rows="2" />')
            ->assertSee('<p class="sr-only" role="status">Loading leads…</p>', false)
            ->assertSee('<table class="table" aria-busy="true" aria-label="Loading leads…">', false)
            ->assertSee('<tr class="skeleton-row" aria-hidden="true"><td><span class="skeleton skeleton-sm"></span></td><td><span class="skeleton skeleton-lg"></span></td><td><span class="skeleton skeleton-md"></span></td><td><span class="skeleton skeleton-sm"></span></td></tr>', false)
            ->assertDontSee('empty-row', false);
    });
});

describe('pagination', function () {
    it('says what is showing and disables both arrows on a single page', function () {
        $this->blade('<x-ui.pagination :paginator="$p" />', ['p' => pagesOf(5, 1)])
            ->assertSee('<div class="table-foot"><span>Showing 1–5 of 5</span><div class="pager">', false)
            ->assertSee('<button class="btn btn-icon" type="button" aria-label="Previous page" disabled><svg', false)
            ->assertSee('<button class="btn btn-icon is-current" type="button" aria-current="page">1</button>', false)
            ->assertSee('<button class="btn btn-icon" type="button" aria-label="Next page" disabled><svg', false);
    });

    it('names what is counted', function () {
        $this->blade('<x-ui.pagination :paginator="$p" noun="leads" />', ['p' => pagesOf(48, 1, 8)])
            ->assertSee('<span>Showing 1–8 of 48 leads</span>', false);
    });

    it('says when there is nothing to show', function () {
        $this->blade('<x-ui.pagination :paginator="$p" noun="files" />', ['p' => pagesOf(0, 1)])
            ->assertSee('<span>Showing 0 files</span>', false);
    });

    it('moves pages through Livewire', function () {
        $this->blade('<x-ui.pagination :paginator="$p" />', ['p' => pagesOf(30, 2)])
            ->assertSee('<span>Showing 11–20 of 30</span>', false)
            ->assertSee('aria-label="Previous page" wire:click="previousPage"', false)
            ->assertSee('<button class="btn btn-icon" type="button" wire:click="gotoPage(1)">1</button>', false)
            ->assertSee('<button class="btn btn-icon is-current" type="button" aria-current="page">2</button>', false)
            ->assertSee('aria-label="Next page" wire:click="nextPage"', false);
    });

    it('keeps a long run of pages short', function () {
        $view = $this->blade('<x-ui.pagination :paginator="$p" />', ['p' => pagesOf(200, 10)]);

        $view->assertSeeInOrder(['>1</button>', '…', '>9</button>', '>10</button>', '>11</button>', '…', '>20</button>'], false)
            ->assertDontSee('>5</button>', false)
            ->assertDontSee('>15</button>', false);
    });
});

describe('status pill', function () {
    it('shows a content status from its enum', function (ContentStatus $status, string $html) {
        $this->blade('<x-ui.status :status="$s" />', ['s' => $status])->assertSee($html, false);
    })->with([
        [ContentStatus::Published, '<span class="status status-published">Published</span>'],
        [ContentStatus::Draft, '<span class="status status-draft">Draft</span>'],
    ]);

    it('shows a lead status from its enum', function (LeadStatus $status, string $html) {
        $this->blade('<x-ui.status :status="$s" />', ['s' => $status])->assertSee($html, false);
    })->with([
        [LeadStatus::New, '<span class="status status-new">New</span>'],
        [LeadStatus::InProgress, '<span class="status status-progress">In Progress</span>'],
        [LeadStatus::Qualified, '<span class="status status-qualified">Qualified</span>'],
        [LeadStatus::Closed, '<span class="status status-closed">Closed</span>'],
    ]);

    it('shows a user status by name', function (string $status, string $html) {
        $this->blade('<x-ui.status :status="$s" />', ['s' => $status])->assertSee($html, false);
    })->with([
        ['enabled', '<span class="status status-enabled">Enabled</span>'],
        ['disabled', '<span class="status status-disabled">Disabled</span>'],
        ['invited', '<span class="status status-invited">Invited</span>'],
    ]);

    it('refuses a status the reference has no colour for', function () {
        $this->blade('<x-ui.status status="archived" />');
    })->throws(ViewException::class, 'Unknown status [archived]');
});

describe('empty state', function () {
    it('renders the list-empty screen', function () {
        $this->blade('<x-ui.empty-state icon="file-text" title="No published items." text="Start by creating approved content."><x-ui.button href="#" icon="plus">Add new</x-ui.button></x-ui.empty-state>')
            ->assertSeeInOrder([
                '<div class="empty-state"><div class="icon-badge"><svg', 'class="icon-xl lucide lucide-file-text"',
                '</svg></div><h2 class="h4">No published items.</h2><p class="muted">Start by creating approved content.</p>',
                '<a class="btn btn-primary" href="#">', '</div>',
            ], false);
    });
});

describe('skeleton', function () {
    it('renders one placeholder bar', function () {
        $this->blade('<x-ui.skeleton size="lg" />')
            ->assertSee('<span class="skeleton skeleton-lg"></span>', false);
    });
});
