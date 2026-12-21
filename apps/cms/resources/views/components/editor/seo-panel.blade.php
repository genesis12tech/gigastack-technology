{{--
| reference/cms SEO panel (S13, and its over-limit state): meta title (60) and description (160) with
| counters, the address (read-only: the website's routes fix it), canonical URL, social image and its alt
| text, and the search result preview. The preview titles the page as the website does: the meta title
| through Settings › SEO's title pattern, or the default title when there is none.
--}}
@php
    /** @var \App\Livewire\Content\ContentEditor $editor */
    $editor = \Livewire\Livewire::current();
    $new = $editor->isNew();
    $settings = (array) data_get(\App\Domain\Settings\Models\SiteSettingsVersion::query()->latest('version')->first()?->data, 'seo', []);
    $pattern = (string) ($settings['titlePattern'] ?? '{page}');
    $defaultTitle = (string) ($settings['defaultTitle'] ?? '');
    $defaultDescription = (string) ($settings['defaultDescription'] ?? '');
    $metaTitle = (string) $editor->value('seo.metaTitle');
    $metaDescription = (string) $editor->value('seo.metaDescription');
    $path = $new ? '' : $editor->item()->websitePath();
    $host = (string) (parse_url((string) config('cms.website_url'), PHP_URL_HOST) ?? '');
    $url = implode(' › ', [$host, ...array_values(array_filter(explode('/', $path), fn (string $segment): bool => $segment !== ''))]);
    $base = $editor->addressBase();
    $baseUrl = implode(' › ', [$host, ...array_values(array_filter(explode('/', $base), fn (string $segment): bool => $segment !== ''))]);
    $website = rtrim((string) config('cms.website_url'), '/');
    $social = $editor->value('seo.socialImage');
    // Its own id: the editable slug in Basics (articles, case studies, services) is f-slug (reference: seo-slug).
    $slugId = \App\Livewire\Content\ContentEditor::fieldId('slug');
@endphp
<section class="card panel" aria-label="SEO metadata" x-data="{ pattern: @js($pattern), defaultTitle: @js($defaultTitle), defaultDescription: @js($defaultDescription) }">
<h2 class="h4">SEO</h2>
<x-editor.text path="seo.metaTitle" label="Meta title" :placeholder="$new ? 'Page title in search results' : null" :max="60" limit="Keep the meta title to 60 characters or fewer." />
<x-editor.text path="seo.metaDescription" label="Meta description" :placeholder="$new ? 'Short summary for search results' : null" :rows="4" :max="160" limit="Keep the meta description to 160 characters or fewer." />
@if ($new)
<x-ui.field :for="$slugId.'-address'" label="Slug"><x-ui.input :value="''" :placeholder="$base.'…'" readonly x-bind:value="$wire.form.slug ? '{{ $base }}' + $wire.form.slug : ''" /></x-ui.field>
@else
<x-ui.field :for="$slugId.'-address'" label="Slug"><x-ui.input :value="$path" readonly /></x-ui.field>
@endif
<x-editor.text path="seo.canonicalUrl" label="Canonical URL" :placeholder="$new ? $website.$base.'…' : null" />
<div class="field"><span class="label">Social image</span>@if (is_array($social) && ($social['url'] ?? null))<img class="media media-video" src="{{ \App\Support\MediaUrl::to((string) $social['url']) }}" alt="">@endif<x-ui.button variant="secondary" size="sm" icon="image" id="social-image" x-on:click="$dispatch('media-dialog-open', { path: 'seo.socialImage' })">{{ is_array($social) && ($social['url'] ?? null) ? 'Change image' : 'Choose image' }}</x-ui.button></div>
@if (is_array($social))
<x-editor.text path="seo.socialImage.alt" label="Social image alt text" />
@else
<x-ui.field :for="\App\Livewire\Content\ContentEditor::fieldId('seo.socialImage.alt')" label="Social image alt text"><x-ui.input value="" disabled /></x-ui.field>
@endif
<div class="field"><span class="label">Search result preview</span><div class="seo-preview">@if ($new)<span class="seo-url" x-text="@js($baseUrl) + ($wire.form.slug ? ' › ' + $wire.form.slug : '')">{{ $baseUrl }}</span><span class="seo-title" x-text="$wire.form.seo.metaTitle ? pattern.replaceAll('{page}', $wire.form.seo.metaTitle) : 'Meta title'">Meta title</span><span class="seo-desc" x-text="$wire.form.seo.metaDescription || 'Meta description appears here.'">Meta description appears here.</span>@else<span class="seo-url">{{ $url }}</span><span class="seo-title" x-text="$wire.form.seo.metaTitle ? pattern.replaceAll('{page}', $wire.form.seo.metaTitle) : defaultTitle">{{ $metaTitle !== '' ? str_replace('{page}', $metaTitle, $pattern) : $defaultTitle }}</span><span class="seo-desc" x-text="$wire.form.seo.metaDescription || defaultDescription">{{ $metaDescription !== '' ? $metaDescription : $defaultDescription }}</span>@endif</div></div>
</section>
