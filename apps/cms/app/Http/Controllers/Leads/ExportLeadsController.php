<?php

namespace App\Http\Controllers\Leads;

use App\Domain\Leads\Actions\ExportLeads;
use App\Domain\Leads\LeadFilters;
use App\Domain\Leads\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The CSV behind the inbox's Export CSV dialog (FR-C13): the inbox's own filters, from its address.
 */
final class ExportLeadsController
{
    public function __invoke(Request $request, ExportLeads $export): StreamedResponse
    {
        Gate::authorize('export', Lead::class);

        return $export->handle(LeadFilters::fromArray($request->query()));
    }
}
