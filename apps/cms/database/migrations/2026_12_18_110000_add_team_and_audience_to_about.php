<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The About page's "The team behind your project" and "Who we work with" sections (FR-W15, FR-C18): the about
 * page's draft and published payloads get team, founderNote (null: the founder has not written it yet),
 * audience and fitCheck with the approved copy, after commitments. Payloads that already have them are left
 * alone.
 */
return new class extends Migration
{
    private const array TEAM = [
        'head' => [
            'eyebrow' => 'Our team',
            'heading' => 'The team behind your project',
            'intro' => 'Strategists, designers, developers and marketers working as one team in Kolkata. You get one point of contact and the right specialist for every stage.',
            'link' => null,
        ],
        'items' => [
            ['title' => 'Strategy and UX', 'icon' => null, 'text' => 'Research, site maps and page plans built around how your buyers decide.'],
            ['title' => 'Design and brand', 'icon' => null, 'text' => 'Visual systems, identities and logos that make you look as good as you are.'],
            ['title' => 'Development', 'icon' => null, 'text' => 'Websites and apps built on Next.js, Laravel, WordPress, Flutter, React Native, Swift and Kotlin.'],
            ['title' => 'Digital marketing', 'icon' => null, 'text' => 'SEO, paid search, social, email and content, measured in qualified enquiries.'],
        ],
    ];

    private const array AUDIENCE = [
        'head' => [
            'eyebrow' => 'Who we work with',
            'heading' => 'Who we work with',
            'intro' => 'We do our best work with businesses that sell on trust, where a clear, credible website decides whether a buyer picks up the phone.',
            'link' => null,
        ],
        'items' => [
            ['title' => 'Professional services', 'icon' => null, 'text' => 'Accountants, consultants, architects and other firms whose clients need to understand the service before they enquire.'],
            ['title' => 'B2B and SaaS companies', 'icon' => null, 'text' => 'Product sites, demo funnels and lead generation for teams with a sales cycle to support.'],
            ['title' => 'E-commerce and D2C brands', 'icon' => null, 'text' => 'Faster product pages and smoother checkouts that turn browsers into buyers.'],
            ['title' => 'Startups', 'icon' => null, 'text' => 'A first website, brand or app that looks established from day one.'],
        ],
    ];

    private const array FIT_CHECK = [
        'goodFit' => [
            'heading' => 'We’re a great fit if',
            'items' => [
                'You want more qualified enquiries, not just a new look',
                'You value a clear plan and fixed scope',
                'You want to own and update your site after launch',
            ],
        ],
        'poorFit' => [
            'heading' => 'We’re probably not the right fit if',
            'items' => [
                'You need the cheapest possible template site',
                'You want a site live by the end of the week',
                'You’re not ready to share goals or approve the plan',
            ],
        ],
    ];

    public function up(): void
    {
        $this->eachAboutPayload(function (array $payload): array {
            if (array_key_exists('team', $payload)) {
                return $payload;
            }

            return $this->insertAfter($payload, 'commitments', [
                'team' => self::TEAM,
                'founderNote' => null,
                'audience' => self::AUDIENCE,
                'fitCheck' => self::FIT_CHECK,
            ]);
        });
    }

    public function down(): void
    {
        $this->eachAboutPayload(function (array $payload): array {
            unset($payload['team'], $payload['founderNote'], $payload['audience'], $payload['fitCheck']);

            return $payload;
        });
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    private function eachAboutPayload(callable $change): void
    {
        $page = DB::table('pages')->where('key', 'about')->first(['id', 'draft', 'published']);
        if ($page === null) {
            return;
        }
        $update = [];
        foreach (['draft', 'published'] as $column) {
            if ($page->{$column} !== null) {
                $payload = (array) json_decode($page->{$column}, true, flags: JSON_THROW_ON_ERROR);
                $update[$column] = json_encode($change($payload), JSON_THROW_ON_ERROR);
            }
        }
        if ($update !== []) {
            DB::table('pages')->where('id', $page->id)->update($update);
        }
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
