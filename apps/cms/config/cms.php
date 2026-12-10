<?php

return [

    /*
    | Where db:seed reads the contract fixtures (the live website content). Defaults to the monorepo's
    | packages/contracts/fixtures; set CMS_FIXTURES_PATH where the CMS is deployed without the repo.
    */

    'fixtures_path' => env('CMS_FIXTURES_PATH', base_path('../../packages/contracts/fixtures')),

    /*
    | The public website, for the top bar's "View website" link.
    */

    'website_url' => env('CMS_WEBSITE_URL', 'https://gigastacktechnology.in'),

];
