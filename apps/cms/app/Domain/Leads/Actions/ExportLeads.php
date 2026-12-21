<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\LeadFilters;
use App\Domain\Leads\Models\Lead;
use Illuminate\Support\Carbon;
use OpenSpout\Writer\WriterInterface;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV (reference/cms export-csv, FR-C13): exactly the leads the inbox filters show, newest first,
 * as UTF-8 with a BOM so Excel reads ₹ and accents. The reference's seven columns come first, then the
 * contact fields (product owner, 2026-12-15). A cell that a spreadsheet would run as a formula (= + - @)
 * is written as text, with a leading apostrophe.
 */
final class ExportLeads
{
    public const array HEADER = ['Lead ID', 'Name', 'Company', 'Service', 'Status', 'Source page', 'Received', 'Email', 'Phone', 'City', 'Budget', 'Message'];

    public static function fileName(): string
    {
        return 'gigastack-leads-'.Carbon::now((string) config('app.display_timezone'))->format('Y-m-d').'.csv';
    }

    public function handle(LeadFilters $filters): StreamedResponse
    {
        $name = self::fileName();

        return response()->streamDownload(function () use ($filters, $name): void {
            $writer = SimpleExcelWriter::streamDownload($name, 'csv', fn (WriterInterface $writer) => $writer->openToFile('php://output'), shouldAddBom: true)
                ->noHeaderRow();
            $writer->addRow(self::HEADER);

            foreach ($filters->apply(Lead::query())->lazy(500) as $lead) {
                $writer->addRow(array_map(self::text(...), $this->row($lead)));
            }

            $writer->close();
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return list<string>
     */
    private function row(Lead $lead): array
    {
        return [
            $lead->reference,
            $lead->name,
            (string) $lead->company,
            $lead->serviceLabel(),
            $lead->status->label(),
            (string) $lead->source_page,
            (string) $lead->created_at?->copy()->setTimezone((string) config('app.display_timezone'))->format('Y-m-d H:i'),
            (string) $lead->email,
            (string) $lead->phone,
            (string) $lead->city,
            (string) $lead->budgetLabel(),
            $lead->message,
        ];
    }

    private static function text(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
