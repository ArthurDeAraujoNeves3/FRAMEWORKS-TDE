<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Reports\Report;
use App\Reports\ReportBuilder;
use App\Reports\ReportType;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __invoke(Request $request, ReportBuilder $builder): Response
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(ReportType::class)],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'format' => ['required', Rule::in(['pdf', 'csv'])],
        ]);

        $report = $builder->build(
            ReportType::from($data['type']),
            CarbonImmutable::parse($data['from'])->startOfDay(),
            CarbonImmutable::parse($data['to'])->endOfDay(),
        );

        $filename = Str::slug($report->title).'-'.now()->format('Y-m-d');

        return $data['format'] === 'pdf'
            ? Pdf::loadView('reports.pdf', ['report' => $report])->setPaper('a4', 'landscape')->download("{$filename}.pdf")
            : $this->csv($report, "{$filename}.csv");
    }

    /**
     * CSV com BOM e ponto e vírgula, que o Excel em português abre direto.
     */
    private function csv(Report $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$report->title.' — '.$report->period], ';', escape: '');
            fputcsv($out, [], ';', escape: '');
            fputcsv($out, $report->columns, ';', escape: '');
            foreach ($report->rows as $row) {
                fputcsv($out, $row, ';', escape: '');
            }
            if (count($report->summary)) {
                fputcsv($out, [], ';', escape: '');
                foreach ($report->summary as $label => $value) {
                    fputcsv($out, [$label, $value], ';', escape: '');
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
