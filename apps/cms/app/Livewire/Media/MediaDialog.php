<?php

namespace App\Livewire\Media;

use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Media\MediaRules;
use App\Domain\Media\MediaType;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The Add media dialog (reference/cms media-dialog-empty, FR-C08), one per editor. An image button opens
 * it for its field; the editor uploads a file or picks one from the library, describes it, and "Use media"
 * hands the field the image. Alt text is required before an image is used, and is kept on the image as
 * the suggestion next time.
 */
class MediaDialog extends Component
{
    use WithFileUploads;

    public bool $open = false;

    /** The editor field the image is for: featuredImage, hero.image, seo.socialImage or gallery.N. */
    public string $path = '';

    public ?string $chosen = null;

    public string $alt = '';

    public ?TemporaryUploadedFile $upload = null;

    /** The refused file, "name · size", for the reference's error. */
    public ?string $refused = null;

    /** The uploaded file's name, shown in the progress row once uploaded. */
    public ?string $uploaded = null;

    #[On('media-dialog-open')]
    public function show(string $path): void
    {
        $this->authorize('viewAny', MediaAsset::class);

        $this->reset('chosen', 'alt', 'upload', 'refused', 'uploaded');
        $this->resetValidation();
        $this->path = $path;
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function updatedUpload(AddMediaAsset $add): void
    {
        $this->authorize('create', MediaAsset::class);
        $file = $this->upload;
        $this->reset('chosen', 'refused', 'uploaded');
        if ($file === null) {
            return;
        }

        if (Validator::make(['file' => $file], ['file' => MediaRules::upload()])->fails()) {
            $this->refused = $file->getClientOriginalName().' · '.MediaLibrary::size((int) $file->getSize());
        } else {
            $asset = $add->handle((string) $file->getRealPath(), $file->getClientOriginalName(), $this->user());
            $this->chosen = $asset->id;
            $this->uploaded = $asset->original_name;
        }
        $this->upload = null;
    }

    public function choose(string $id): void
    {
        $asset = MediaAsset::query()->whereIn('mime_type', MediaType::RASTER)->findOrFail($id);
        $this->chosen = $asset->id;
        $this->alt = (string) $asset->alt;
    }

    /**
     * Hands the field the chosen image with its alt text (FR-C08: alt text required before use).
     */
    public function use(): void
    {
        $this->alt = trim($this->alt);
        $this->validate(
            ['chosen' => ['required', 'string'], 'alt' => ['required', 'string', 'max:500']],
            ['alt.required' => 'Describe the image for people who can’t see it.', 'chosen.required' => 'Choose an image.'],
        );

        $asset = MediaAsset::query()->whereIn('mime_type', MediaType::RASTER)->findOrFail($this->chosen);
        $this->authorize('update', $asset);
        $asset->forceFill(['alt' => $this->alt])->save();

        $this->dispatch('media-chosen', path: $this->path, assetId: $asset->id, alt: $this->alt);
        $this->open = false;
    }

    public function render(): View
    {
        /** @var Collection<int, MediaAsset> $library */
        $library = $this->open
            ? MediaAsset::query()->whereIn('mime_type', MediaType::RASTER)->with(['media', 'usages'])->orderByDesc('created_at')->orderByDesc('id')->get()
            : new Collection;

        return view('livewire.media.media-dialog', [
            'library' => $library,
            'uploadedAsset' => $this->uploaded !== null && $this->chosen !== null ? MediaAsset::query()->find($this->chosen) : null,
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : abort(403);
    }
}
