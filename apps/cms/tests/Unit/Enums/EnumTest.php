<?php

use App\Domain\Content\Enums\BlockType;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Enums\OfferTier;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Enums\LeadStatus;
use cebe\openapi\Reader;
use cebe\openapi\spec\Schema;

/**
 * C1: the domain enums. Values the website receives come from packages/contracts/openapi and must match
 * it exactly; values only the CMS screens use come from reference/cms (docs/audit-cms.md).
 */
function contractSchema(string $name): Schema
{
    $path = dirname(__DIR__, 5).'/packages/contracts/openapi/components/schemas/'.$name.'.yaml';

    /** @var Schema $schema */
    $schema = Reader::readFromYamlFile($path, Schema::class, false);

    return $schema;
}

/**
 * @param  array<int, BackedEnum>  $cases
 * @return list<int|string>
 */
function values(array $cases): array
{
    return array_map(fn (BackedEnum $case): int|string => $case->value, $cases);
}

describe('enums the contract defines', function () {
    it('SubServiceLayout matches SubService.layout, with the CMS select labels', function () {
        expect(values(SubServiceLayout::cases()))->toBe(contractSchema('SubService')->properties['layout']->enum)
            ->and(SubServiceLayout::options())->toBe([
                'sections' => 'Full-width sections',
                'sections-form' => 'Full-width sections + enquiry form',
                'article' => 'Article with “On this page” rail',
            ]);
    });

    it('InsightTopic matches InsightTopic, labels included', function () {
        $schema = contractSchema('InsightTopic');

        expect(values(InsightTopic::cases()))->toBe($schema->enum)
            ->and(InsightTopic::options())->toBe($schema->getExtensions()['x-enum-labels']);
    });

    it('BlockType matches the ContentBlock discriminator, in order', function () {
        expect(values(BlockType::cases()))->toBe(array_keys(contractSchema('ContentBlock')->discriminator->mapping))
            ->and(BlockType::options())->toBe([
                'heading' => 'Heading',
                'paragraph' => 'Paragraph',
                'quote' => 'Quote',
                'image' => 'Image',
                'stat' => 'Stat',
            ]);
    });

    it('OfferTier matches SubServiceSectionOffer.linkedOffer without its null', function () {
        $linkedOffer = contractSchema('SubServiceSectionOffer')->properties['linkedOffer'];

        expect(values(OfferTier::cases()))->toBe(array_values(array_filter($linkedOffer->enum, fn ($v) => $v !== null)))
            ->and($linkedOffer->nullable)->toBeTrue()
            ->and(OfferTier::options())->toBe(['Launch' => 'Launch', 'Optimize' => 'Optimize', 'Grow' => 'Grow', 'Evolve' => 'Evolve']);
    });
});

describe('enums the CMS screens define', function () {
    it('Role: the three roles of the user form, with their descriptions', function () {
        expect(values(Role::cases()))->toBe(['administrator', 'lead_manager', 'content_editor'])
            ->and(Role::options())->toBe([
                'administrator' => 'Administrator',
                'lead_manager' => 'Lead Manager',
                'content_editor' => 'Content Editor',
            ])
            ->and(Role::Administrator->description())->toBe('Everything, including users')
            ->and(Role::LeadManager->description())->toBe('Leads only: view, update, export')
            ->and(Role::ContentEditor->description())->toBe('Pages, services, case studies, insights, media');
    });

    it('ContentStatus: draft and published, as the list filters show them', function () {
        expect(values(ContentStatus::cases()))->toBe(['draft', 'published'])
            ->and(ContentStatus::options())->toBe(['draft' => 'Draft', 'published' => 'Published']);
    });

    it('LeadStatus: the four lead statuses, values as the screens\' data-status', function () {
        expect(values(LeadStatus::cases()))->toBe(['new', 'progress', 'qualified', 'closed'])
            ->and(LeadStatus::options())->toBe([
                'new' => 'New',
                'progress' => 'In Progress',
                'qualified' => 'Qualified',
                'closed' => 'Closed',
            ]);
    });
});
