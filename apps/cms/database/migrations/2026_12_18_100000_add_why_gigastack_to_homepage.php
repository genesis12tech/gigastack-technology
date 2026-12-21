<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The homepage "Why Gigastack" band (FR-W14, FR-C17): the home page's draft and published payloads get
 * sectionHeads.why and whyPoints with the approved copy, and the draft and published Site settings get the
 * section after Services, visible on the default background. Archived settings versions stay as they were.
 * Payloads that already have the band are left alone.
 */
return new class extends Migration
{
    private const array HEAD = [
        'eyebrow' => 'Why Gigastack',
        'heading' => 'Built for results, not just a better-looking website',
        'intro' => 'A new website is only worth it if more of the right people get in touch. Everything we do is aimed at that.',
        'link' => null,
    ];

    private const array POINTS = [
        ['title' => 'Clarity first', 'line' => 'We structure and write your pages around the questions buyers actually ask, so visitors understand what you do before they scroll.'],
        ['title' => 'One accountable team', 'line' => 'Strategy, design, code and marketing in one place. One contact, one plan, no finger-pointing between vendors.'],
        ['title' => 'Fixed scope, no surprises', 'line' => 'You sign off the scope, sitemap and milestones before design starts, so costs and timelines don’t drift.'],
        ['title' => 'Yours to own', 'line' => 'An editable CMS, clean code and full handover notes. Change your site yourself, and never feel locked in.'],
    ];

    public function up(): void
    {
        $this->eachHomePayload(function (array $payload): array {
            if (! isset($payload['sectionHeads']) || isset($payload['sectionHeads']['why'])) {
                return $payload;
            }
            $payload['sectionHeads'] = $this->insertAfter($payload['sectionHeads'], 'services', ['why' => self::HEAD]);

            return $this->insertAfter($payload, 'services', ['whyPoints' => self::POINTS]);
        });

        $this->eachSectionList(function (array $sections, string $background): array {
            if (in_array('why', array_column($sections, 'key'), true)) {
                return $sections;
            }
            $after = array_search('services', array_column($sections, 'key'), true);
            $at = $after === false ? 0 : $after + 1;
            array_splice($sections, $at, 0, [['key' => 'why', 'label' => 'Why Gigastack', 'visible' => true, $background => 'default']]);

            return $sections;
        });
    }

    public function down(): void
    {
        $this->eachHomePayload(function (array $payload): array {
            unset($payload['sectionHeads']['why'], $payload['whyPoints']);

            return $payload;
        });

        $this->eachSectionList(fn (array $sections): array => array_values(array_filter($sections, fn (array $s): bool => ($s['key'] ?? null) !== 'why')));
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    private function eachHomePayload(callable $change): void
    {
        $page = DB::table('pages')->where('key', 'home')->first(['id', 'draft', 'published']);
        if ($page === null) {
            return;
        }
        $update = [];
        foreach (['draft', 'published'] as $column) {
            if ($page->{$column} !== null) {
                $update[$column] = json_encode($change($this->decode($page->{$column})), JSON_THROW_ON_ERROR);
            }
        }
        DB::table('pages')->where('id', $page->id)->update($update);
    }

    /**
     * The homepage section list of each draft and published settings version: `data` in the editor shape
     * (home.sections, bg) or the older contract shape (homepage.sections, background), and the Settings in
     * `public` ({settings, navigation}).
     *
     * @param  callable(array<mixed>, string): array<mixed>  $change
     */
    private function eachSectionList(callable $change): void
    {
        $versions = DB::table('site_settings_versions')->whereIn('status', ['draft', 'published'])->get(['id', 'data', 'public']);
        foreach ($versions as $version) {
            $update = [];
            $data = $this->decode($version->data);
            if (is_array($data['home']['sections'] ?? null)) {
                $data['home']['sections'] = $change($data['home']['sections'], 'bg');
                $update['data'] = json_encode($data, JSON_THROW_ON_ERROR);
            } elseif (is_array($data['homepage']['sections'] ?? null)) {
                $data['homepage']['sections'] = $change($data['homepage']['sections'], 'background');
                $update['data'] = json_encode($data, JSON_THROW_ON_ERROR);
            }
            if ($version->public !== null) {
                $public = $this->decode($version->public);
                if (is_array($public['settings']['homepage']['sections'] ?? null)) {
                    $public['settings']['homepage']['sections'] = $change($public['settings']['homepage']['sections'], 'background');
                    $update['public'] = json_encode($public, JSON_THROW_ON_ERROR);
                }
            }
            if ($update !== []) {
                DB::table('site_settings_versions')->where('id', $version->id)->update($update);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $json): array
    {
        return (array) json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $items
     * @param  array<string, mixed>  $insert
     * @return array<string, mixed>
     */
    private function insertAfter(array $items, string $key, array $insert): array
    {
        $at = array_search($key, array_keys($items), true);
        if ($at === false) {
            return $items + $insert;
        }

        return array_slice($items, 0, $at + 1, true) + $insert + array_slice($items, $at + 1, null, true);
    }
};
