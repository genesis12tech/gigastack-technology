<?php

namespace App\Http\Controllers\Api;

use App\Domain\Leads\Actions\NextLeadReference;
use App\Domain\Leads\Actions\RecordLead;
use App\Http\Requests\Api\EnquiryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class EnquiryController
{
    public function __invoke(EnquiryRequest $request, RecordLead $record, NextLeadReference $references): JsonResponse
    {
        // The honeypot: answered like a real enquiry, so a bot cannot tell, and discarded.
        if (filled($request->input('website'))) {
            return response()->json(['reference' => $references->peek()], 201);
        }

        $lead = $record->handle($request->enquiry(), $request->header('Idempotency-Key') ?: (string) Str::ulid());

        return response()->json(['reference' => $lead->reference], 201);
    }
}
