<?php

use App\Domain\Leads\Models\Lead;
use Illuminate\Support\Carbon;

/**
 * The eight leads on reference/cms lead-inbox (LD-0141..LD-0148), received in India time, plus older
 * ones up to the reference's "of 48". LD-0148 and LD-0147 have not been opened.
 */
function referenceLeads(int $total = 48): void
{
    $rows = [
        ['LD-0148', 'Alex Morgan', 'Harbourline Accounting', 'web-design', 'new', '2026-10-30 10:42', '/services/web-design', false],
        ['LD-0147', 'Riya Sen', 'Cartwheel Logistics', 'digital-marketing', 'new', '2026-10-29 18:05', '/case-studies/logistics-saas', false],
        ['LD-0146', 'Arjun Mehta', 'Pinecrest Health', 'web-development', 'progress', '2026-10-29 11:17', '/services/web-development', true],
        ['LD-0145', 'Sneha Kapoor', 'Lumen Architects', 'web-design', 'qualified', '2026-10-28 16:40', '/', true],
        ['LD-0144', 'David Fernandes', 'Northwind Exports', 'not-sure', 'progress', '2026-10-27 09:58', '/contact', true],
        ['LD-0143', 'Meera Iyer', 'Brightpath Tutors', 'digital-marketing', 'closed', '2026-10-25 14:22', '/insights/enquiry-form-fixes', true],
        ['LD-0142', 'Kunal Bose', 'Fieldline Agritech', 'web-development', 'qualified', '2026-10-24 12:03', '/services/web-development', true],
        ['LD-0141', 'Priyanka Das', 'Saltwater Studio', 'web-design', 'closed', '2026-10-22 17:31', '/case-studies', true],
    ];

    foreach ($rows as [$reference, $name, $company, $service, $status, $received, $source, $read]) {
        $at = Carbon::parse($received, 'Asia/Kolkata')->utc();
        Lead::factory()->create([
            'reference' => $reference, 'name' => $name, 'company' => $company, 'service' => $service, 'status' => $status,
            'source_page' => $source, 'created_at' => $at, 'status_changed_at' => $at, 'read_at' => $read ? $at : null,
            'email' => strtolower(explode(' ', $name)[0]).'@'.strtolower(explode(' ', $company)[0]).'.in', 'phone' => null,
        ]);
    }

    foreach (range(1, $total - count($rows)) as $n) {
        $at = Carbon::parse('2026-10-22 09:00', 'Asia/Kolkata')->subHours($n * 6)->utc();
        Lead::factory()->create(['reference' => sprintf('LD-%04d', 140 - $n), 'status' => 'closed', 'created_at' => $at, 'status_changed_at' => $at, 'read_at' => $at]);
    }
}
