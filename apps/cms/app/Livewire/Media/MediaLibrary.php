<?php

namespace App\Livewire\Media;

use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Media\Actions\RemoveMedia;
use App\Domain\Media\Actions\RestoreMedia;
use App\Domain\Media\MediaInUse;
use App\Domain\Media\MediaRules;
use App\Domain\Media\MediaType;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * The media library (reference/cms media-library, FR-C08): every image, newest first, 12 a page, with
 * search by name and a type filter. Upload adds JPG, PNG or WebP files up to 5 MB; Remove asks first,
 * is refused while a published page uses the image, and can be undone for 30 seconds.
 */
#[Layout('components.layouts.admin')]
#[Title('Media · Gigastack Technology CMS')]
class MediaLibrary extends Component
{
    use WithFileUploads, WithPagination;

    public const int PER_PAGE = 12;

    /** The type filter's values and the stored types they match. */
    public const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    public ?string $selected = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploads = [];

    public function mount(): void
    {
        $this->authorize('viewAny', MediaAsset::class);
    }

    public function updatedQ(): void
    {
        $this->resetPage();
        $this->selected = null;
    }

    public function updatedType(): void
    {
        $this->updatedQ();
    }

    /**
     * Adds every acceptable file; the reference says how many went in, or which did not.
     */
    public function updatedUploads(AddMediaAsset $add): void
    {
        $this->authorize('create', MediaAsset::class);

        $added = 0;
        $refused = [];
        foreach ($this->uploads as $file) {
            if (Validator::make(['file' => $file], ['file' => MediaRules::upload()])->fails()) {
                $refused[] = $file->getClientOriginalName();

                continue;
            }
            $add->handle((string) $file->getRealPath(), $file->getClientOriginalName(), $this->user());
            $added++;
        }
        $this->uploads = [];
        $this->resetPage();

        if ($refused !== []) {
            $who = count($refused) === 1 ? $refused[0].' was' : count($refused).' files were';
            $this->dispatch('toast', message: "{$who} not uploaded. ".MediaRules::MESSAGE, error: true);
        } elseif ($added > 0) {
            $this->dispatch('toast', message: $added === 1 ? 'File uploaded' : "{$added} files uploaded");
        }
    }

    public function select(string $id): void
    {
        $this->selected = $this->selected === $id ? null : $id;
    }

    /**
     * Opens the Remove confirmation, unless a published page uses the image: then says why it stays.
     */
    public function confirmRemove(): void
    {
        $asset = $this->selectedAsset();
        if ($asset === null) {
            return;
        }
        $this->authorize('delete', $asset);

        $published = $asset->publishedPagesCount();
        if ($published > 0) {
            $this->dispatch('toast', message: MediaInUse::onPublishedPages($asset, $published)->getMessage(), error: true);

            return;
        }

        $this->dispatch('open-confirm', name: 'remove-media');
    }

    public function remove(RemoveMedia $remove): void
    {
        $asset = $this->selectedAsset();
        if ($asset === null) {
            return;
        }
        $this->authorize('delete', $asset);

        try {
            $remove->handle($asset, $this->user());
        } catch (MediaInUse $refused) {
            $this->dispatch('toast', message: $refused->getMessage(), error: true);

            return;
        }

        $this->selected = null;
        $this->dispatch('toast', message: $asset->original_name.' removed', undo: ['event' => 'media-restore', 'params' => ['id' => $asset->id]]);
    }

    #[On('media-restore')]
    public function restore(string $id, RestoreMedia $restore): void
    {
        $this->authorize('create', MediaAsset::class);

        if ($restore->handle($id, $this->user())) {
            $this->dispatch('toast', message: 'Image restored');
        } else {
            $this->dispatch('toast', message: 'This image can’t be restored any more.', error: true);
        }
    }

    public function render(): View
    {
        $all = MediaAsset::query()->where('mime_type', '!=', MediaType::MP4)->count();
        $assets = $this->filtered()
            ->with(['media', 'usages'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE);
        $selected = $this->selectedAsset();

        return view('livewire.media.media-library', [
            'assets' => $assets,
            'all' => $all,
            'selectedAsset' => $selected,
            'selectedPages' => $selected?->pagesCount() ?? 0,
        ]);
    }

    /**
     * "1.8 MB" or "640 KB", as the reference writes sizes.
     */
    public static function size(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * "used in 2 pages", or "not used yet".
     */
    public static function use(MediaAsset $asset): string
    {
        $pages = $asset->usages->unique(fn ($usage): string => $usage->usable_type.'|'.$usage->usable_id)->count();

        return $pages === 0 ? 'not used yet' : 'used in '.$pages.' '.($pages === 1 ? 'page' : 'pages');
    }

    /**
     * @return Builder<MediaAsset>
     */
    private function filtered(): Builder
    {
        $term = trim($this->q);

        return MediaAsset::query()
            ->where('mime_type', '!=', MediaType::MP4)
            ->when($term !== '', fn (Builder $query) => $query->where('original_name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when(isset(self::TYPES[$this->type]), fn (Builder $query) => $query->where('mime_type', self::TYPES[$this->type]));
    }

    private function selectedAsset(): ?MediaAsset
    {
        return $this->selected === null ? null : MediaAsset::query()->find($this->selected);
    }

    private function user(): User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : abort(403);
    }
}
