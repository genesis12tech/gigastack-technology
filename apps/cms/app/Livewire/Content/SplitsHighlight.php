<?php

namespace App\Livewire\Content;

/**
 * Headlines with a highlighted phrase (hero, CTA band). The payload holds the whole headline and the
 * phrase it ends with; the reference editor shows the headline without the phrase ("Turning ideas into")
 * beside a "Highlighted phrase" field ("digital impact.").
 */
trait SplitsHighlight
{
    protected function withoutHighlight(string $headline, ?string $highlight): string
    {
        $highlight = trim((string) $highlight);

        return $highlight !== '' && str_ends_with($headline, $highlight)
            ? rtrim(substr($headline, 0, -strlen($highlight)))
            : $headline;
    }

    protected function withHighlight(string $headline, ?string $highlight): string
    {
        $headline = trim($headline);
        $highlight = trim((string) $highlight);

        return $highlight === '' ? $headline : trim($headline.' '.$highlight);
    }

    /**
     * The service, sub-service and case-study screens mark where the phrase sits with "…", because it can
     * be mid-headline: "Websites that are fast, secure and yours to own." shows as "Websites that are … and
     * yours to own." beside "fast, secure".
     */
    protected function withEllipsis(string $headline, ?string $highlight): string
    {
        $highlight = trim((string) $highlight);
        $at = $highlight === '' ? false : strpos($headline, $highlight);

        return $at === false ? $headline : substr_replace($headline, '…', $at, strlen($highlight));
    }

    /**
     * The whole headline from the field and its phrase: the phrase takes the place of "…", or goes at the end
     * when the "…" was removed.
     */
    protected function fromEllipsis(string $field, ?string $highlight): string
    {
        $field = trim($field);
        $highlight = trim((string) $highlight);
        $at = strpos($field, '…');

        if ($highlight === '' || $at === false) {
            return $this->withHighlight($field, $highlight);
        }

        return substr_replace($field, $highlight, $at, strlen('…'));
    }

    /**
     * The hero and CTA band as the fields show them.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function splitHeadlines(array $payload): array
    {
        $payload['hero']['headline'] = $this->withoutHighlight((string) ($payload['hero']['headline'] ?? ''), $payload['hero']['highlight'] ?? null);
        $cta = is_array($payload['ctaBand'] ?? null) ? $payload['ctaBand'] : [];
        $payload['ctaBand'] = [
            'heading' => $this->withoutHighlight((string) ($cta['heading'] ?? ''), $cta['highlight'] ?? null),
            'highlight' => $cta['highlight'] ?? null,
            'text' => $cta['text'] ?? null,
            'buttonLabel' => $cta['buttonLabel'] ?? null,
        ];

        return $payload;
    }

    /**
     * The whole headlines back in the payload; a CTA band with no text is no override (null).
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    protected function joinHeadlines(array $form): array
    {
        $form['hero']['headline'] = $this->withHighlight((string) ($form['hero']['headline'] ?? ''), $form['hero']['highlight'] ?? null);
        $cta = $form['ctaBand'];
        $empty = trim((string) ($cta['heading'] ?? '')) === '' && trim((string) ($cta['highlight'] ?? '')) === '' && trim((string) ($cta['text'] ?? '')) === '';
        $form['ctaBand'] = $empty ? null : [...$cta, 'heading' => $this->withHighlight((string) ($cta['heading'] ?? ''), $cta['highlight'] ?? null)];

        return $form;
    }
}
