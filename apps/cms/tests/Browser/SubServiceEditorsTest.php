<?php

use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;

/**
 * C4 step 2 in a real browser: the 27 reference/cms service-editor-{sub-service} screens, from the seeded
 * live content, at 1440 in both themes, with no JavaScript errors or accessibility issues. With the five
 * service screens (ServiceEditorsTest) these are the gate's 32 service screens; the screenshots are
 * compared by eye with the reference files.
 */
beforeEach(function () {
    seedLiveSite();
    $this->editor = tap(User::factory()->create(['name' => 'Priya Ghosh']), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->editor);
});

function openSubServiceScreen(User $user, ThemePreference $theme, string $slug): mixed
{
    $user->forceFill(['theme' => $theme])->save();
    $subService = SubService::query()->where('slug', $slug)->firstOrFail();

    return visit('/services/'.$subService->service->slug.'/'.$slug)->resize(1440, 1024)->assertScript('document.documentElement.dataset.theme', $theme->value);
}

it('opens each sub-service editor (reference service-editor-*)', function (string $slug, ThemePreference $theme) {
    $subService = SubService::query()->where('slug', $slug)->firstOrFail();
    $cards = $subService->layout->value === 'sections-form'
        ? ['Business outcomes', 'Our approach', 'Offer', 'Enquiry form']
        : ['Requirement band', 'Technology', 'How we work', 'Standards', 'Engagement models', 'Selected work', 'Closing call to action'];

    $page = openSubServiceScreen($this->editor, $theme, $slug)
        ->assertTitle('Edit '.$subService->title.' · Gigastack Technology CMS')
        ->assertSee('Basics')->assertSee('Hero')->assertSee('FAQs');
    foreach ($cards as $card) {
        $page->assertSee($card);
    }

    $page->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'sub-service-editor-'.$slug.'-'.$theme->value);
})->with([
    'php-framework', 'mean-stack', 'mern-stack', 'wordpress', 'e-commerce', 'cms',
    'ux-research-site-map', 'wireframes-prototyping', 'ui-visual-design-system', 'landing-page-design', 'website-redesign',
    'native-app-development', 'react-native-app-development', 'flutter-app-development', 'hybrid-app-development',
    'swift-app-development', 'kotlin-app-development', 'java-app-development',
    'seo-ai-optimization', 'ppc-management', 'social-media-marketing', 'content-marketing', 'email-marketing',
    'brand-strategy', 'brand-identity', 'custom-logo-design', 'rebrand-solutions',
])->with(ThemePreference::cases());

it('shows the collapsed Technology items on "+ 8 more items"', function () {
    openSubServiceScreen($this->editor, ThemePreference::Light, 'mern-stack')
        ->assertScript('document.querySelectorAll("#tech .repeat-item:not([hidden])").length', 4)
        ->click('#tech [data-more]')
        ->assertScript('document.querySelectorAll("#tech .repeat-item:not([hidden])").length', 12)
        ->assertMissing('#tech [data-more]');
});

it('saves a change from the editor', function () {
    openSubServiceScreen($this->editor, ThemePreference::Light, 'brand-identity')
        ->fill('#f-sections-offer-card-timeline', '5–7 weeks')
        ->click('#save')
        ->assertSee('Draft saved');

    $offer = collect(SubService::query()->where('slug', 'brand-identity')->firstOrFail()->draft['sections'])->firstWhere('type', 'offer');
    expect($offer['card']['timeline'])->toBe('5–7 weeks');
});
