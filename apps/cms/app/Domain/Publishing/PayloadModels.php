<?php

namespace App\Domain\Publishing;

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use Illuminate\Database\Eloquent\Model;

/**
 * Every model whose draft and published payloads the website reads.
 */
final class PayloadModels
{
    /** @var list<class-string<Model&Publishable>> */
    public const array ALL = [Page::class, LegalPage::class, Service::class, SubService::class, CaseStudy::class, Insight::class];
}
