<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\ReportService;

class ReportController extends BaseController
{
    public function index()
    {
        $organizerId = $this->organizerScopeId();
        $type        = (string) ($this->request->getGet('type') ?: 'sales');
        $startDate   = $this->request->getGet('start_date') ?: null;
        $endDate     = $this->request->getGet('end_date') ?: null;
        $eventId     = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $report = (new ReportService())->getReportData($type, $organizerId, $startDate, $endDate, $eventId);
        $events = (new EventModel())->getManagedEvents($organizerId);

        $reportTypes = [
            'events'            => 'FR-061: Daftar Acara',
            'sales'             => 'FR-062: Penjualan Tiket',
            'payments'          => 'FR-063: Transaksi Pembayaran',
            'revenue'           => 'FR-064: Pendapatan per Acara',
            'ticket_categories' => 'FR-065: Penjualan per Kategori Tiket',
            'participants'      => 'FR-066: Daftar Peserta',
            'attendance'        => 'FR-067: Kehadiran Peserta (Check-in)',
        ];

        return view('admin/reports/index', [
            'title'       => 'Laporan & Ekspor Data — TIKETIN',
            'report'      => $report,
            'reportTypes' => $reportTypes,
            'type'        => $type,
            'startDate'   => $startDate,
            'endDate'     => $endDate,
            'eventId'     => $eventId,
            'events'      => $events,
        ]);
    }

    public function export(string $format)
    {
        $organizerId = $this->organizerScopeId();
        $type        = (string) ($this->request->getGet('type') ?: 'sales');
        $startDate   = $this->request->getGet('start_date') ?: null;
        $endDate     = $this->request->getGet('end_date') ?: null;
        $eventId     = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $service = new ReportService();
        $report  = $service->getReportData($type, $organizerId, $startDate, $endDate, $eventId);

        $periodLabel = ($startDate || $endDate)
            ? (($startDate ? indo_date($startDate) : 'Awal') . ' s/d ' . ($endDate ? indo_date($endDate) : 'Sekarang'))
            : 'Semua Periode';

        $fileSlug = 'TIKETIN-' . $type . '-' . date('Ymd-His');

        if ($format === 'pdf') {
            $binary = $service->renderPdf($report, $periodLabel);
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileSlug . '.pdf"')
                ->setBody($binary);
        }

        if ($format === 'excel') {
            $binary = $service->renderExcel($report);
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileSlug . '.xlsx"')
                ->setBody($binary);
        }

        return redirect()->to('/admin/reports')->with('error', 'Format ekspor tidak didukung.');
    }
}
