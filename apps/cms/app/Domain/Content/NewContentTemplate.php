<?php

namespace App\Domain\Content;

use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use DomainException;
use Illuminate\Database\Eloquent\Model;

/**
 * The blank payload a new item starts from (FR-C10, reference/cms *-new). It is a seeded sibling's draft with
 * its content emptied, so the parts no editor field sets (labels, section types and eyebrows, breadcrumbs)
 * keep the shape the website expects: text becomes empty, lists of items become empty, lists of lines keep
 * their length (pain points, notes, outcomes) with every line empty, and a new sub-service gets the sections
 * of its chosen layout.
 */
final class NewContentTemplate
{
    /** Kept as the sibling has them: not content, and no editor field sets them. */
    private const array KEEP = ['type', 'anchor', 'eyebrow', 'labels', 'sectionHeads', 'breadcrumb', 'sampleLabel', 'resultsHeading', 'author', 'noindex', 'layout', 'style', 'flipped', 'next', 'linkLabel', 'buttonLabel', 'showCtaBand', 'href'];

    /** Lists of items whose shape is kept with the text emptied (the hero buttons and the sections). */
    private const array SHAPED = ['buttons', 'sections'];

    /**
     * @param  class-string<Model>  $type
     * @return array<string, mixed>
     */
    public static function for(string $type, ?Service $parent = null, ?SubServiceLayout $layout = null): array
    {
        return match ($type) {
            CaseStudy::class => self::caseStudy(),
            Insight::class => self::insight(),
            Service::class => self::service(),
            SubService::class => self::subService($parent ?? throw new DomainException('A new sub-service needs its parent.'), $layout ?? SubServiceLayout::Sections),
            default => throw new DomainException("No new-item template for {$type}."),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function caseStudy(): array
    {
        return [
            ...self::fromSibling(CaseStudy::query()->orderBy('id')->first()?->draft),
            'sample' => true,
            'services' => [],
            'results' => [['value' => '', 'label' => '', 'verified' => false, 'source' => 'client']],
            'gallery' => [],
            'blocks' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function insight(): array
    {
        return [
            ...self::fromSibling(Insight::query()->orderBy('id')->first()?->draft),
            'publishedOn' => now()->toDateString(),
            'readTimeMinutes' => 1,
            'blocks' => [['type' => 'paragraph', 'text' => '']],
            'relatedService' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function service(): array
    {
        $draft = self::fromSibling(Service::query()->orderBy('position')->first()?->draft);
        // The sibling's own labels go: the hero eyebrow follows the name (ServiceEditor), the services
        // grid is named per service, and the selected-work card is the sibling's case study.
        unset($draft['work']);
        if (is_array($draft['sectionHeads']['services'] ?? null)) {
            $draft['sectionHeads']['services']['eyebrow'] = '';
        }

        return [
            ...$draft,
            'eyebrow' => '',
            'offer' => '',
            'relatedCaseStudy' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function subService(Service $parent, SubServiceLayout $layout): array
    {
        $sibling = SubService::query()->where('layout', $layout)->orderBy('position')->first()
            ?? SubService::query()->orderBy('position')->first();
        $draft = self::fromSibling($sibling?->draft);
        $name = (string) ($parent->draft['name'] ?? $parent->title);
        $breadcrumb = is_array($draft['breadcrumb'] ?? null) ? $draft['breadcrumb'] : [];
        $breadcrumb[max(0, count($breadcrumb) - 1)] = ['label' => $name, 'href' => '/services/'.$parent->slug];
        $sections = is_array($draft['sections'] ?? null) ? $draft['sections'] : [];

        return [
            ...$draft,
            'pillar' => (string) $parent->slug,
            'layout' => $layout->value,
            'breadcrumb' => array_values($breadcrumb),
            // The hero eyebrow names the sibling page ("Branding · Brand Identity"), unlike the section eyebrows.
            'hero' => [...(is_array($draft['hero'] ?? null) ? $draft['hero'] : []), 'eyebrow' => ''],
            'sections' => array_values(array_filter($sections, fn (mixed $section): bool => ! is_array($section) || ($section['type'] ?? null) !== 'work')),
        ];
    }

    /**
     * The sibling's draft, emptied, without its own address, images or name.
     *
     * @return array<string, mixed>
     */
    private static function fromSibling(mixed $draft): array
    {
        /** @var array<string, mixed> $blank */
        $blank = is_array($draft) ? self::blank($draft) : [];

        return [...$blank, 'name' => '', 'slug' => '', 'href' => '', 'featuredImage' => null, 'seo' => ['metaTitle' => null, 'metaDescription' => null, 'canonicalUrl' => null, 'socialImage' => null, 'noindex' => false]];
    }

    private static function blank(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && in_array($key, self::KEEP, true)) {
            return $value;
        }

        if (is_string($value)) {
            return '';
        }

        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            $blank = [];
            foreach ($value as $childKey => $child) {
                $blank[$childKey] = self::blank($child, (string) $childKey);
            }

            return $blank;
        }

        $ofLines = $value !== [] && array_filter($value, fn (mixed $item): bool => ! is_string($item)) === [];
        if ($ofLines || in_array($key, self::SHAPED, true)) {
            return array_map(fn (mixed $item): mixed => self::blank($item), $value);
        }

        return [];
    }
}
