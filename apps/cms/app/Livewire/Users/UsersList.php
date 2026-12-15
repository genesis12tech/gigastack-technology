<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Users & Roles (reference/cms users-list, FR-C14): search by name or email, filter by status, 10 a page, in the order they were added (as the reference lists them).
 */
#[Layout('components.layouts.admin')]
#[Title('Users & Roles · Gigastack Technology CMS')]
class UsersList extends Component
{
    use WithPagination;

    public const int PER_PAGE = 10;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
        $this->status = in_array($this->status, ['enabled', 'disabled'], true) ? $this->status : '';
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('q', 'status');
        $this->resetPage();
    }

    /**
     * "Today, 09:12", or the date and time in India; "—" for someone who never signed in.
     */
    public static function lastSignIn(?Carbon $at): string
    {
        if ($at === null) {
            return '—';
        }

        $tz = (string) config('app.display_timezone');
        $local = $at->copy()->setTimezone($tz);

        return $local->isSameDay(Carbon::now($tz)) ? 'Today, '.$local->format('H:i') : $local->format('j M Y, H:i');
    }

    public function render(): View
    {
        $this->authorize('viewAny', User::class);
        $term = trim($this->q);

        $users = User::query()
            ->with('roles')
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($this->status === 'enabled', fn (Builder $query) => $query->whereNull('disabled_at'))
            ->when($this->status === 'disabled', fn (Builder $query) => $query->whereNotNull('disabled_at'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.users.users-list', ['users' => $users]);
    }
}
