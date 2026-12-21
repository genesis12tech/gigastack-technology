<?php

use App\Domain\Content\Data\AboutPageData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Identity\Enums\Role;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\PreviewUrl;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Livewire\Content\AboutEditor;
use App\Livewire\Content\ContactEditor;
use App\Livewire\Content\HomepageEditor;
use App\Livewire\Content\LegalEditor;
use App\Livewire\Content\PagesList;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/**
 * C3: the Pages list and the page editors (FR-C03, FR-C04) with the editor states of reference/cms
 * page-editor-* (saving, saved, validation error, server failure), Publish and Unpublish (S29), the SEO
 * panel limits (S13), repeaters and the legal publish rule.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->editor = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function fixedPage(string $key): Page
{
    $payload = contractFixture("getPage/{$key}.json");

    return Page::factory()->published()->create(['key' => $key, 'draft' => $payload, 'published' => $payload]);
}

function legalPage(string $slug = 'privacy-policy'): LegalPage
{
    $payload = contractFixture("getLegalPage/{$slug}.json");

    return LegalPage::factory()->create(['slug' => $slug, 'title' => $payload['title'], 'draft' => $payload]);
}

describe('pages list', function () {
    beforeEach(function () {
        fixedPage('home');
        fixedPage('about');
        fixedPage('contact');
        Page::factory()->create(['key' => 'services-hub', 'draft' => ['title' => 'Services hub']]);
        legalPage('privacy-policy');
        legalPage('terms');
    });

    it('lists the fixed pages and the legal pages, not the hubs', function () {
        Livewire::test(PagesList::class)
            ->assertSeeInOrder(['Homepage', '/', 'Fixed page', 'About Us', '/about', 'Contact Us', '/contact', 'Privacy Policy', 'Awaiting approved text', 'Legal page', 'Terms'])
            ->assertDontSee('Services hub')
            ->assertSee('Showing 1–5 of 5');
    });

    it('searches by title and filters by status, with Clear', function () {
        Livewire::test(PagesList::class)
            ->set('search', 'policy')
            ->assertSee('Privacy Policy')->assertDontSee('Homepage')->assertSee('Showing 1–1 of 1')
            ->set('search', '')->set('status', 'draft')
            ->assertSee('Terms')->assertDontSee('About Us')
            ->set('search', 'nothing like this')
            ->assertSee('No pages match these filters.')->assertSee('Showing 0 of 5')
            ->call('clear')
            ->assertSet('search', '')->assertSet('status', '')->assertSee('Homepage');
    });

    it('shows the empty state when there are no pages', function () {
        Page::query()->delete();
        LegalPage::query()->delete();

        Livewire::test(PagesList::class)->assertSee('No published items.')->assertSee('Start by creating approved content.');
    });

    it('is closed to Lead Managers', function () {
        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

        $this->get('/pages')->assertForbidden();
        $this->get('/pages/home')->assertForbidden();
    });
});

describe('every editor keeps its page as it is', function () {
    it('saves an untouched page back unchanged', function (string $editor, string $key) {
        $page = fixedPage($key);
        CaseStudy::factory()->published()->create(['slug' => 'accounting-firm', 'draft' => contractFixture('getCaseStudy/accounting-firm.json')]);

        Livewire::test($editor)->call('save')->assertHasNoErrors()->assertSet('failed', false);

        expect($page->fresh()->draft)->toEqual(contractFixture("getPage/{$key}.json"));
    })->with([
        'Homepage' => [HomepageEditor::class, 'home'],
        'About' => [AboutEditor::class, 'about'],
        'Contact' => [ContactEditor::class, 'contact'],
    ]);

    it('saves an untouched legal page back unchanged', function (string $slug) {
        $legal = legalPage($slug);

        Livewire::test(LegalEditor::class, ['legal' => $legal])->call('save')->assertHasNoErrors();

        expect($legal->fresh()->draft)->toEqual(contractFixture("getLegalPage/{$slug}.json"));
    })->with(['privacy-policy', 'terms']);
});

describe('homepage editor', function () {
    beforeEach(function () {
        $this->page = fixedPage('home');
    });

    it('shows the headline without its highlighted phrase, and saves the whole headline to the draft only', function () {
        Livewire::test(HomepageEditor::class)
            ->assertSet('form.hero.headline', 'Turning ideas into')
            ->assertSet('form.hero.highlight', 'digital impact.')
            ->set('form.hero.headline', 'Turning good ideas into')
            ->call('save')
            ->assertDispatched('toast', message: 'Draft saved')
            ->assertDispatched('editor-saved')
            ->assertSet('savedLabel', 'saved')
            ->assertSee('Published');

        $page = $this->page->fresh();
        expect($page->draft['hero']['headline'])->toBe('Turning good ideas into digital impact.')
            ->and($page->published['hero']['headline'])->toBe('Turning ideas into digital impact.');
    });

    it('lists every failing field, saves nothing, and moves focus to the summary', function () {
        Livewire::test(HomepageEditor::class)
            ->set('form.hero.headline', '')
            ->set('form.hero.buttons.1.href', '')
            ->call('save')
            ->assertHasErrors(['form.hero.headline', 'form.hero.buttons.1.href'])
            ->assertDispatched('editor-invalid')
            ->assertNotDispatched('toast')
            ->assertSee('Check 2 fields before saving.')
            ->assertSee('Hero headline — add a headline')
            ->assertSee('Button 2 link — add a link')
            ->assertSee('href="#f-hero-headline"', false)
            ->assertSee('Add a hero headline.');

        expect($this->page->fresh()->draft['hero']['headline'])->toBe('Turning ideas into digital impact.');
    });

    it('keeps the input after a server failure and saves on Retry', function () {
        Page::saving(fn () => throw new RuntimeException('database went away'));

        $editor = Livewire::test(HomepageEditor::class)
            ->set('form.hero.eyebrow', 'Kept after the failure')
            ->call('save')
            ->assertSet('failed', true)
            ->assertSee('Could not save. Retry safely — nothing was published.')
            ->assertSee('Retry')
            ->assertSet('form.hero.eyebrow', 'Kept after the failure');

        Page::flushEventListeners();
        $editor->call('retry')->assertSet('failed', false)->assertDontSee('Could not save.');

        expect($this->page->fresh()->draft['hero']['eyebrow'])->toBe('Kept after the failure');
    });

    it('asks before publishing, then publishes what is on screen', function () {
        $editor = Livewire::test(HomepageEditor::class)
            ->set('form.hero.lead', 'A new lead.')
            ->call('requestPublish')
            ->assertDispatched('open-confirm', name: 'publish')
            ->assertSee('Publish this page?')
            ->assertSee('It will appear on the website within a minute.');

        expect($this->page->fresh()->published['hero']['lead'])->not->toBe('A new lead.');

        $editor->call('publish')
            ->assertDispatched('toast', message: 'Published. It will appear on the website within a minute.')
            ->assertSet('savedLabel', 'published');

        expect($this->page->fresh()->published['hero']['lead'])->toBe('A new lead.')
            ->and($this->page->revisions()->count())->toBe(1);
    });

    it('unpublishes after asking, keeping the draft', function () {
        Livewire::test(HomepageEditor::class)
            ->assertSee('Unpublish this page?')
            ->assertSee('Unpublish')
            ->call('unpublish')
            ->assertDispatched('toast', message: 'Unpublished. Its link now shows ‘page not found’.')
            ->assertSet('savedLabel', 'unpublished')
            ->assertSee('Draft')
            ->assertDontSeeHtml('id="unpublish"');

        expect($this->page->fresh())->status->toBe(ContentStatus::Draft)->published->toBeNull();
    });

    it('features up to 2 case studies and needs 3 insights to publish', function () {
        CaseStudy::factory()->published()->create(['slug' => 'accounting-firm', 'draft' => contractFixture('getCaseStudy/accounting-firm.json')]);
        $editor = Livewire::test(HomepageEditor::class)
            ->assertSee('Featured case studies')->assertSee('(up to 2)')
            ->assertSee('Featured insights')->assertSee('(pick 3)')
            ->call('toggleChip', 'featured.caseStudies', 'third-one', 2)
            ->assertSet('form.featured.caseStudies', ['accounting-firm', 'logistics-saas'])
            ->call('toggleChip', 'featured.insights', 'service-pages', 3)
            ->assertSet('form.featured.insights', ['enquiry-form-fixes', 'mobile-performance']);

        $editor->call('save')->assertHasNoErrors();
        $editor->call('requestPublish')
            ->assertHasErrors('form.featured.insights')
            ->assertSee('Featured insights — pick 3')
            ->assertNotDispatched('open-confirm');
    });

    it('builds the card for a newly featured case study from its published page', function () {
        $study = contractFixture('getCaseStudy/accounting-firm.json');
        CaseStudy::factory()->published()->create(['slug' => 'accounting-firm', 'draft' => $study]);
        Livewire::test(HomepageEditor::class)
            ->call('toggleChip', 'featured.caseStudies', 'logistics-saas', 2)
            ->call('toggleChip', 'featured.caseStudies', 'accounting-firm', 2)
            ->call('toggleChip', 'featured.caseStudies', 'accounting-firm', 2)
            ->assertSet('form.featured.caseStudies', ['accounting-firm'])
            ->call('save');

        $cards = $this->page->fresh()->draft['featuredCaseStudies'];
        expect($cards)->toHaveCount(1)
            ->and($cards[0])->toMatchArray([
                'slug' => 'accounting-firm',
                'eyebrow' => 'Professional services · Web Design + Development',
                'title' => $study['title'],
                'stats' => [
                    ['value' => '2.1×', 'label' => 'enquiries per month, first quarter after launch'],
                    ['value' => '1.4 s', 'label' => 'mobile load time, down from 5.8 s'],
                ],
                'linkLabel' => 'Read the case study',
            ]);
    });

    it('keeps the meta title to 60 and the description to 160 characters', function () {
        Livewire::test(HomepageEditor::class)
            ->set('form.seo.metaTitle', str_repeat('a', 61))
            ->set('form.seo.metaDescription', str_repeat('b', 161))
            ->call('save')
            ->assertHasErrors(['form.seo.metaTitle', 'form.seo.metaDescription'])
            ->assertSee('Keep the meta title to 60 characters or fewer.')
            ->assertSee('Keep the meta description to 160 characters or fewer.')
            ->assertSee('Meta title — keep it to 60 characters');
    });

    it('shows the search preview through the title pattern, and a read-only address', function () {
        SiteSettingsVersion::query()->create(['version' => 1, 'data' => contractFixture('getSettings/default.json'), 'created_by' => $this->editor->id]);

        Livewire::test(HomepageEditor::class)
            ->assertSeeHtml('<span class="seo-title"')
            ->assertSee('Gigastack Technology — web design, development and marketing')
            ->set('form.seo.metaTitle', 'Web design in Kolkata')
            ->call('save')
            ->assertSee('Web design in Kolkata | Gigastack Technology')
            ->assertSeeHtml('value="/" readonly');
    });

    it('adds, removes and reorders buttons', function () {
        Livewire::test(HomepageEditor::class)
            ->call('reorder', 'hero.buttons', 1, 0)
            ->assertSet('form.hero.buttons.0.label', 'See how we work')
            ->call('addButton')
            ->assertSet('form.hero.buttons.2', ['label' => '', 'href' => ''])
            ->call('removeItem', 'hero.buttons', 2)
            ->call('save');

        expect(array_column($this->page->fresh()->draft['hero']['buttons'], 'label'))->toBe(['See how we work', 'Discuss a Project']);
    });

    it('edits the Why Gigastack band: heading, intro and up to 4 points, added, removed and reordered', function () {
        $editor = Livewire::test(HomepageEditor::class)
            ->assertSeeInOrder(['Section headings', 'Why Gigastack', '(4 points)', 'Eyebrow', 'Section heading', 'Intro', 'Point 1', 'Point', 'Line', 'Point 4', 'Featured content'])
            ->assertSet('form.sectionHeads.why.heading', 'Built for results, not just a better-looking website')
            ->assertSet('form.whyPoints.0.title', 'Clarity first')
            ->call('addWhyPoint')
            ->assertCount('form.whyPoints', 4)
            ->call('reorder', 'whyPoints', 3, 0)
            ->call('removeItem', 'whyPoints', 3)
            ->call('addWhyPoint')
            ->assertSet('form.whyPoints.3', ['title' => '', 'line' => ''])
            ->set('form.whyPoints.3', ['title' => 'Fixed scope', 'line' => 'Signed off before design starts.'])
            ->set('form.sectionHeads.why.intro', '')
            ->call('save')
            ->assertHasNoErrors();

        $draft = $this->page->fresh()->draft;
        expect(array_column($draft['whyPoints'], 'title'))->toBe(['Yours to own', 'Clarity first', 'One accountable team', 'Fixed scope'])
            ->and($draft['sectionHeads']['why']['intro'])->toBeNull()
            ->and($this->page->fresh()->published['whyPoints'][0]['title'])->toBe('Clarity first');

        $editor->set('form.sectionHeads.why.heading', '')->call('save')
            ->assertHasErrors('form.sectionHeads.why.heading')
            ->assertSee('Why Gigastack heading — add a heading');
    });

    it('needs all 4 Why Gigastack points, each with its line, to publish', function () {
        Livewire::test(HomepageEditor::class)
            ->call('removeItem', 'whyPoints', 3)
            ->set('form.whyPoints.1.line', '')
            ->call('save')
            ->assertHasNoErrors()
            ->call('requestPublish')
            ->assertHasErrors(['form.whyPoints', 'form.whyPoints.1.line'])
            ->assertSee('Why Gigastack — add all 4 points')
            ->assertSee('Point 2 line — add the line')
            ->assertNotDispatched('open-confirm');

        expect($this->page->fresh()->published['whyPoints'])->toHaveCount(4);
    });

    it('keeps the image and offers Change image, which opens the Add media dialog', function () {
        Livewire::test(HomepageEditor::class)
            ->assertSee('Featured image')
            ->assertSeeHtml('src="'.rtrim((string) config('cms.website_url'), '/').'/images/314eaf1d00099111.jpg"')
            ->assertSee('Change image')
            ->assertSeeHtml('x-on:click="'.e("\$dispatch('media-dialog-open', { path: 'hero.image' })").'"')
            ->assertDontSee('The media library arrives in a later update.')
            ->set('form.hero.image.alt', '')
            ->call('save')
            ->assertSee('Featured image alt text — add alt text');
    });

    it('links Preview to a fresh signed draft-mode link', function () {
        Livewire::test(HomepageEditor::class)->assertSeeHtml('href="'.route('content.preview', ['type' => 'page', 'id' => $this->page->id]).'" target="_blank"');

        $location = $this->get(route('content.preview', ['type' => 'page', 'id' => $this->page->id]))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

        expect($location)->toStartWith(rtrim((string) config('cms.website_url'), '/').'/api/draft?')
            ->and($query)->toMatchArray(['type' => 'page', 'id' => $this->page->id])
            ->and(app(PreviewUrl::class)->isValid('page', $this->page->id, (int) $query['expires'], (string) $query['signature']))->toBeTrue();
    });

    it('refuses Preview for unknown types and to Lead Managers', function () {
        $this->get('/content/user/'.$this->editor->id.'/preview')->assertNotFound();

        $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));
        $this->get(route('content.preview', ['type' => 'page', 'id' => $this->page->id]))->assertForbidden();
    });
});

describe('about and contact editors', function () {
    it('renumbers process steps after a reorder', function () {
        $page = fixedPage('about');

        Livewire::test(AboutEditor::class)
            ->assertSee('About Us')->assertSee('Story')->assertSee('Value cards')->assertSee('Commitment cards')
            ->call('reorder', 'process.steps', 5, 0)
            ->call('save')->assertHasNoErrors();

        $steps = $page->fresh()->draft['process']['steps'];
        expect(array_column($steps, 'number'))->toBe(['01', '02', '03', '04', '05', '06'])
            ->and($steps[0]['title'])->toBe(contractFixture('getPage/about.json')['process']['steps'][5]['title']);
    });

    it('needs at least one story paragraph, with text', function () {
        fixedPage('about');

        Livewire::test(AboutEditor::class)
            ->call('addTo', 'story.paragraphs', 'paragraph')
            ->call('save')
            ->assertSee('Paragraph 3 — add text')
            ->call('removeItem', 'story.paragraphs', 2)
            ->call('save')->assertHasNoErrors();
    });

    it('edits the Team and Who we work with sections, and saves no founder note while it is empty (FR-C18)', function () {
        $page = fixedPage('about');
        $about = contractFixture('getPage/about.json');

        Livewire::test(AboutEditor::class)
            ->assertSeeInOrder(['Commitment cards', 'Team', 'Discipline cards', 'Founder note', 'Who we work with', 'Audience cards', 'Fit check', 'Great fit points', 'Not the right fit points', 'CTA band'])
            ->assertDontSee('Remove founder note')
            ->set('form.team.items.1.text', 'Identities and logos.')
            ->call('addTo', 'fitCheck.poorFit.items', 'paragraph')
            ->set('form.fitCheck.poorFit.items.3', 'You want us to copy a competitor')
            ->call('save')->assertHasNoErrors();

        $draft = $page->fresh()->draft;
        expect($draft['team']['items'][1]['text'])->toBe('Identities and logos.')
            ->and($draft['fitCheck']['poorFit']['items'])->toHaveCount(4)
            ->and($draft['founderNote'])->toBeNull()
            ->and($draft['audience'])->toEqual($about['audience'])
            ->and(fn () => AboutPageData::validate($draft))->not->toThrow(Throwable::class);
    });

    it('needs the whole founder note once any of it is filled, and can remove it again', function () {
        $page = fixedPage('about');

        Livewire::test(AboutEditor::class)
            ->set('form.founderNote.quote', 'Why we started.')
            ->call('save')
            ->assertSee('Founder name — add the name')
            ->assertSee('Founder role — add the role')
            ->assertSee('Founder photo — choose a photo')
            ->assertDontSee('Founder quote — add the quote')
            ->assertSee('Remove founder note')
            ->call('removeFounderNote')
            ->call('save')->assertHasNoErrors();

        expect($page->fresh()->draft['founderNote'])->toBeNull();
    });

    it('publishes a complete founder note with its photo', function () {
        $page = fixedPage('about');
        $asset = MediaAsset::factory()->withFile(width: 800, height: 800)->create();

        $editor = Livewire::test(AboutEditor::class)
            ->set('form.founderNote.quote', 'We kept seeing good businesses lose buyers to unclear websites.')
            ->set('form.founderNote.name', 'A. Founder')
            ->set('form.founderNote.role', 'Founder, Gigastack Technology')
            ->dispatch('media-chosen', path: 'founderNote.photo', assetId: $asset->id, alt: '')
            ->call('save')
            ->assertSee('Founder photo alt text — add alt text')
            ->set('form.founderNote.photo.alt', 'The founder at the studio')
            ->call('publish')->assertHasNoErrors();

        $note = $page->fresh()->published['founderNote'];
        expect($note['name'])->toBe('A. Founder')
            ->and($note['photo']['url'])->toBe($asset->url())
            ->and($note['photo']['alt'])->toBe('The founder at the studio');
        $editor->assertSee('Remove founder note');
    });

    it('edits the enquiry form wording and the thank-you page, but not the contact channels', function () {
        $page = fixedPage('contact');

        Livewire::test(ContactEditor::class)
            ->assertSee('Enquiry form')->assertSee('Thank-you page')->assertSee('WhatsApp')
            ->assertDontSeeHtml('aria-label="Remove WhatsApp"')
            ->set('form.form.submitLabel', 'Send my enquiry')
            ->call('save')->assertHasNoErrors();

        expect($page->fresh()->draft['form']['submitLabel'])->toBe('Send my enquiry');
    });
});

describe('legal editor', function () {
    beforeEach(function () {
        $this->legal = legalPage('privacy-policy');
    });

    it('says legal text must come from the company while it is Draft', function () {
        Livewire::test(LegalEditor::class, ['legal' => $this->legal])
            ->assertSee('Privacy Policy')
            ->assertSee('Legal text must come from Gigastack Technology Pvt Ltd.')
            ->assertSee('This page stays Draft until approved text is added.')
            ->assertSee('Section 1')->assertSee('Who we are')
            ->assertSee('Add section');
    });

    it('saves a draft without the effective date or the approved text', function () {
        Livewire::test(LegalEditor::class, ['legal' => $this->legal])
            ->set('form.sections.0.heading', 'About us')
            ->call('save')->assertHasNoErrors()->assertDispatched('toast', message: 'Draft saved');

        expect($this->legal->fresh()->draft['sections'][0]['heading'])->toBe('About us');
    });

    it('blocks publishing until there is an effective date and every section has its text', function () {
        $editor = Livewire::test(LegalEditor::class, ['legal' => $this->legal])
            ->call('requestPublish')
            ->assertNotDispatched('open-confirm')
            ->assertSee('Effective date — add the date')
            ->assertSee('Section 1 text — add the approved text');

        $editor->set('form.effectiveDate', '2026-12-01');
        foreach (array_keys($editor->get('form.sections')) as $index) {
            $editor->set("form.sections.{$index}.body", 'Approved text.');
        }

        $editor->call('requestPublish')->assertHasNoErrors()->assertDispatched('open-confirm', name: 'publish')
            ->call('publish')->assertHasNoErrors();

        expect($this->legal->fresh())->status->toBe(ContentStatus::Published)
            ->and($this->legal->fresh()->published['effectiveDate'])->toBe('2026-12-01');
    });

    it('cannot publish without sections, and numbers them in order', function () {
        $editor = Livewire::test(LegalEditor::class, ['legal' => $this->legal]);
        foreach (array_reverse(array_keys($editor->get('form.sections'))) as $index) {
            $editor->call('removeItem', 'sections', $index);
        }

        $editor->set('form.effectiveDate', '2026-12-01')->call('requestPublish')->assertSee('Numbered sections — add a section');

        $editor->call('addSection')->call('addSection')
            ->set('form.sections.0.heading', 'One')->set('form.sections.1.heading', 'Two')
            ->call('reorder', 'sections', 1, 0)->call('save');

        expect($this->legal->fresh()->draft['sections'])->toEqual([
            ['number' => 1, 'heading' => 'Two', 'body' => null],
            ['number' => 2, 'heading' => 'One', 'body' => null],
        ]);
    });
});
