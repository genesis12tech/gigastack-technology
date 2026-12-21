<?php

return [

    /*
    | Where db:seed reads the contract fixtures (the live website content). Defaults to the monorepo's
    | packages/contracts/fixtures; set CMS_FIXTURES_PATH where the CMS is deployed without the repo.
    */

    'fixtures_path' => env('CMS_FIXTURES_PATH', base_path('../../packages/contracts/fixtures')),

    /*
    | packages/tokens (tokens.json, theme-fixture.json): the Site Settings defaults and the theme engine
    | read them. Set CMS_TOKENS_PATH where the CMS is deployed without the repo.
    */

    'tokens_path' => env('CMS_TOKENS_PATH', base_path('../../packages/tokens')),

    /*
    | The public website, for the top bar's "View website" link.
    */

    'website_url' => env('CMS_WEBSITE_URL', 'https://gigastacktechnology.in'),

    /*
    | Shared with the website (REVALIDATE_SECRET on both apps): sent as x-revalidate-secret to
    | {website}/api/revalidate after a publish, unpublish or settings change.
    */

    'revalidate_secret' => env('REVALIDATE_SECRET'),

    /*
    | Signs the 10-minute Preview links (/preview/{type}/{id}). Only the CMS holds it; the website asks
    | the CMS to check a signature. Falls back to APP_KEY.
    */

    'preview_key' => env('CMS_PREVIEW_KEY'),

];
