<?php

use Illuminate\Support\Facades\DB;

/*
| W7 (FR-W15, FR-C18): the about page stored before the Team and Who we work with sections gets them, with no
| founder note, in its draft and published payloads, after commitments. Runs outside RefreshDatabase, like the
| other data migrations.
*/

beforeEach(function () {
    $this->artisan('migrate');
    DB::table('pages')->delete();
    $this->migration = require database_path('migrations/2026_12_18_110000_add_team_and_audience_to_about.php');

    $this->about = contractFixture('getPage/about.json');
    $this->oldAbout = $this->about;
    unset($this->oldAbout['team'], $this->oldAbout['founderNote'], $this->oldAbout['audience'], $this->oldAbout['fitCheck']);

    DB::table('pages')->insert([
        'id' => (string) str()->ulid(), 'key' => 'about', 'status' => 'published', 'published_at' => now(),
        'draft' => json_encode($this->oldAbout), 'published' => json_encode($this->oldAbout), 'created_at' => now(), 'updated_at' => now(),
    ]);
});

afterEach(function () {
    DB::table('pages')->delete();
});

function storedAbout(string $column): mixed
{
    return json_decode((string) DB::table('pages')->where('key', 'about')->value($column), true);
}

it('adds the sections to the draft and published about page, after commitments, once', function () {
    $this->migration->up();
    $this->migration->up();

    expect(storedAbout('draft'))->toEqual($this->about)
        ->and(storedAbout('published'))->toEqual($this->about)
        ->and(storedAbout('published')['founderNote'])->toBeNull();
});

it('keeps a founder note an editor has already added', function () {
    $note = ['quote' => 'Why we started.', 'name' => 'A. Founder', 'role' => 'Founder', 'photo' => ['url' => '/media/a.webp', 'width' => 640, 'height' => 640, 'alt' => 'The founder', 'srcset' => []]];
    DB::table('pages')->where('key', 'about')->update(['draft' => json_encode([...$this->about, 'founderNote' => $note])]);

    $this->migration->up();

    expect(storedAbout('draft')['founderNote'])->toEqual($note);
});

it('takes the sections out again on the way down', function () {
    $this->migration->up();
    $this->migration->down();

    expect(storedAbout('draft'))->toEqual($this->oldAbout)
        ->and(storedAbout('published'))->toEqual($this->oldAbout);
});
