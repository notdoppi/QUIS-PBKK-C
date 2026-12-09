<?php

namespace App\Services;

use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Dashboard statistics & Chart.js datasets for Admin (organizerId = null)
     * or Organizer (organizerId = user id).
     */
    public function getDashboardStats(?int $organizerId = null): array
    {
        // Total Events
        $evBuilder = $this->db->table('events')->where('deleted_at', null);
        if ($organizerId !== null) {
            $evBuilder->where('organizer_id', $organizerId);
        }
        $totalEvents = $evBuilder->countAllResults();

        // Ticket Quota / Sold / Available
        $tcBuilder = $this->db->table('ticket_categories tc')
            ->select('COALESCE(SUM(tc.quota), 0) AS total_quota, COALESCE(SUM(tc.sold_qty), 0) AS total_sold, COALESCE(SUM(tc.reserved_qty), 0) AS total_reserved', false)
            ->join('events e', 'e.id = tc.event_id')
            ->where('tc.deleted_at', null)
            ->where('e.deleted_at', null);
        if ($organizerId !== null) {
            $tcBuilder->where('e.organizer_id', $organizerId);
        }
        $ticketAgg = $tcBuilder->get()->getRowArray();

        // Bookings & Revenue
        $bkBuilder = $this->db->table('bookings b')
            ->select("COUNT(*) AS total_bookings,
                      SUM(CASE WHEN b.status = 'Paid' THEN 1 ELSE 0 END) AS paid_bookings,
                      SUM(CASE WHEN b.status = 'Pending' THEN 1 ELSE 0 END) AS pending_bookings,
                      COALESCE(SUM(CASE WHEN b.status = 'Paid' THEN b.total_amount ELSE 0 END), 0) AS total_revenue", false)
            ->join('events e', 'e.id = b.event_id');
        if ($organizerId !== null) {
            $bkBuilder->where('e.organizer_id', $organizerId);
        }
        $bookingAgg = $bkBuilder->get()->getRowArray();

        // Attendance / Check-in stats
        $etBuilder = $this->db->table('e_tickets et')
            ->select("COUNT(*) AS total_issued,
                      SUM(CASE WHEN et.status = 'Used' THEN 1 ELSE 0 END) AS total_checked_in,
                      SUM(CASE WHEN et.status = 'Valid' THEN 1 ELSE 0 END) AS total_valid", false)
            ->join('booking_items bi', 'bi.id = et.booking_item_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id');
        if ($organizerId !== null) {
            $etBuilder->where('e.organizer_id', $organizerId);
        }
        $attendanceAgg = $etBuilder->get()->getRowArray();

        // Total Users (for Super Admin)
        $totalUsers = $this->db->table('users')->where('deleted_at', null)->countAllResults();

        // Sales Trend (Last 7 days)
        $trendLabels  = [];
        $trendRevenue = [];
        $trendTickets = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $trendLabels[] = date('d M', strtotime($day));

            $dayRevQ = $this->db->table('bookings b')
                ->select('COALESCE(SUM(b.total_amount), 0) AS rev', false)
                ->join('events e', 'e.id = b.event_id')
                ->where('b.status', 'Paid')
                ->where('DATE(b.booking_date)', $day);
            if ($organizerId !== null) {
                $dayRevQ->where('e.organizer_id', $organizerId);
            }
            $trendRevenue[] = (float) ($dayRevQ->get()->getRowArray()['rev'] ?? 0);

            $dayTktQ = $this->db->table('booking_items bi')
                ->select('COALESCE(SUM(bi.quantity), 0) AS qty', false)
                ->join('bookings b', 'b.id = bi.booking_id')
                ->join('events e', 'e.id = b.event_id')
                ->where('b.status', 'Paid')
                ->where('DATE(b.booking_date)', $day);
            if ($organizerId !== null) {
                $dayTktQ->where('e.organizer_id', $organizerId);
            }
            $trendTickets[] = (int) ($dayTktQ->get()->getRowArray()['qty'] ?? 0);
        }

        // Revenue by Category (Doughnut)
        $catQ = $this->db->table('event_categories ec')
            ->select('ec.category_name, COALESCE(SUM(CASE WHEN b.status = "Paid" THEN b.total_amount ELSE 0 END), 0) AS revenue', false)
            ->join('events e', 'e.category_id = ec.id AND e.deleted_at IS NULL', 'left')
            ->join('bookings b', 'b.event_id = e.id', 'left')
            ->where('ec.deleted_at', null)
            ->groupBy('ec.id');
        if ($organizerId !== null) {
            $catQ->where('e.organizer_id', $organizerId);
        }
        $categoryChart = $catQ->get()->getResultArray();

        // Recent Bookings
        $recentQ = $this->db->table('bookings b')
            ->select('b.*, e.event_name')
            ->join('events e', 'e.id = b.event_id')
            ->orderBy('b.created_at', 'DESC')
            ->limit(6);
        if ($organizerId !== null) {
            $recentQ->where('e.organizer_id', $organizerId);
        }
        $recentBookings = $recentQ->get()->getResultArray();

        // Popular Events
        $popQ = $this->db->table('events e')
            ->select('e.id, e.event_name, e.event_date, e.venue, e.status,
                      COALESCE(SUM(tc.quota), 0) AS total_quota,
                      COALESCE(SUM(tc.sold_qty), 0) AS total_sold,
                      COALESCE((SELECT SUM(b.total_amount) FROM bookings b WHERE b.event_id = e.id AND b.status = "Paid"), 0) AS revenue', false)
            ->join('ticket_categories tc', 'tc.event_id = e.id AND tc.deleted_at IS NULL', 'left')
            ->where('e.deleted_at', null)
            ->groupBy('e.id')
            ->orderBy('total_sold', 'DESC')
            ->limit(5);
        if ($organizerId !== null) {
            $popQ->where('e.organizer_id', $organizerId);
        }
        $popularEvents = $popQ->get()->getResultArray();

        $totalQuota     = (int) ($ticketAgg['total_quota'] ?? 0);
        $totalSold      = (int) ($ticketAgg['total_sold'] ?? 0);
        $totalReserved  = (int) ($ticketAgg['total_reserved'] ?? 0);
        $totalAvailable = max(0, $totalQuota - $totalSold - $totalReserved);
        $totalIssued    = (int) ($attendanceAgg['total_issued'] ?? 0);
        $totalCheckedIn = (int) ($attendanceAgg['total_checked_in'] ?? 0);

        return [
            'total_events'     => $totalEvents,
            'total_users'      => $totalUsers,
            'total_quota'      => $totalQuota,
            'total_sold'       => $totalSold,
            'total_reserved'   => $totalReserved,
            'total_available'  => $totalAvailable,
            'total_bookings'   => (int) ($bookingAgg['total_bookings'] ?? 0),
            'paid_bookings'    => (int) ($bookingAgg['paid_bookings'] ?? 0),
            'pending_bookings' => (int) ($bookingAgg['pending_bookings'] ?? 0),
            'total_revenue'    => (float) ($bookingAgg['total_revenue'] ?? 0),
            'total_issued'     => $totalIssued,
            'total_checked_in' => $totalCheckedIn,
            'attendance_rate'  => $totalIssued > 0 ? round(($totalCheckedIn / $totalIssued) * 100, 1) : 0,
            'trend_labels'     => $trendLabels,
            'trend_revenue'    => $trendRevenue,
            'trend_tickets'    => $trendTickets,
            'category_chart'   => $categoryChart,
            'recent_bookings'  => $recentBookings,
            'popular_events'   => $popularEvents,
        ];
    }

    /**
     * Fetch structured report data for all 7 PRD Section 4.8 report types.
     */
    public function getReportData(string $type, ?int $organizerId = null, ?string $startDate = null, ?string $endDate = null, ?int $eventId = null): array
    {
        switch ($type) {
            case 'events': // FR-061 Daftar acara
                $q = $this->db->table('events e')
                    ->select('e.event_name, ec.category_name, u.name AS organizer_name, e.event_date, e.venue, e.status,
                              COALESCE(SUM(tc.quota), 0) AS total_quota, COALESCE(SUM(tc.sold_qty), 0) AS total_sold', false)
                    ->join('event_categories ec', 'ec.id = e.category_id')
                    ->join('users u', 'u.id = e.organizer_id')
                    ->join('ticket_categories tc', 'tc.event_id = e.id AND tc.deleted_at IS NULL', 'left')
                    ->where('e.deleted_at', null)
                    ->groupBy('e.id')
                    ->orderBy('e.event_date', 'ASC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('e.event_date >=', $startDate);
                if ($endDate) $q->where('e.event_date <=', $endDate);
                return [
                    'title'   => 'Laporan Daftar Acara',
                    'headers' => ['Nama Acara', 'Kategori', 'Organizer', 'Tanggal', 'Lokasi', 'Status', 'Total Kuota', 'Terjual'],
                    'rows'    => array_map(static fn($r) => [
                        $r['event_name'], $r['category_name'], $r['organizer_name'],
                        indo_date($r['event_date']), $r['venue'], ucfirst($r['status']),
                        (int) $r['total_quota'], (int) $r['total_sold'],
                    ], $q->get()->getResultArray()),
                ];

            case 'sales': // FR-062 Penjualan tiket
                $q = $this->db->table('bookings b')
                    ->select('b.booking_code, b.booking_date, b.customer_name, b.customer_email, e.event_name,
                              (SELECT COALESCE(SUM(quantity), 0) FROM booking_items bi WHERE bi.booking_id = b.id) AS qty,
                              b.subtotal, b.admin_fee, b.total_amount, b.status', false)
                    ->join('events e', 'e.id = b.event_id')
                    ->orderBy('b.booking_date', 'DESC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('DATE(b.booking_date) >=', $startDate);
                if ($endDate) $q->where('DATE(b.booking_date) <=', $endDate);
                return [
                    'title'   => 'Laporan Penjualan Tiket',
                    'headers' => ['Kode Booking', 'Tanggal', 'Pemesan', 'Acara', 'Qty', 'Subtotal', 'Admin Fee', 'Total', 'Status'],
                    'rows'    => array_map(static fn($r) => [
                        $r['booking_code'], indo_date($r['booking_date'], true), $r['customer_name'],
                        $r['event_name'], (int) $r['qty'], rupiah($r['subtotal']),
                        rupiah($r['admin_fee']), rupiah($r['total_amount']), $r['status'],
                    ], $q->get()->getResultArray()),
                ];

            case 'payments': // FR-063 Transaksi pembayaran
                $q = $this->db->table('payments p')
                    ->select('p.payment_reference, b.booking_code, b.customer_name, e.event_name, p.payment_method, p.amount, p.payment_status, p.paid_at, p.created_at')
                    ->join('bookings b', 'b.id = p.booking_id')
                    ->join('events e', 'e.id = b.event_id')
                    ->orderBy('p.created_at', 'DESC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('DATE(p.created_at) >=', $startDate);
                if ($endDate) $q->where('DATE(p.created_at) <=', $endDate);
                return [
                    'title'   => 'Laporan Transaksi Pembayaran',
                    'headers' => ['Referensi', 'Kode Booking', 'Pemesan', 'Acara', 'Metode', 'Nominal', 'Status', 'Waktu Bayar'],
                    'rows'    => array_map(static fn($r) => [
                        $r['payment_reference'], $r['booking_code'], $r['customer_name'],
                        $r['event_name'], $r['payment_method'], rupiah($r['amount']),
                        $r['payment_status'], $r['paid_at'] ? indo_date($r['paid_at'], true) : '-',
                    ], $q->get()->getResultArray()),
                ];

            case 'revenue': // FR-064 Pendapatan per acara
                $q = $this->db->table('events e')
                    ->select('e.event_name, e.event_date,
                              COUNT(DISTINCT CASE WHEN b.status = "Paid" THEN b.id END) AS paid_orders,
                              COALESCE(SUM(CASE WHEN b.status = "Paid" THEN b.subtotal ELSE 0 END), 0) AS ticket_revenue,
                              COALESCE(SUM(CASE WHEN b.status = "Paid" THEN b.admin_fee ELSE 0 END), 0) AS admin_revenue,
                              COALESCE(SUM(CASE WHEN b.status = "Paid" THEN b.total_amount ELSE 0 END), 0) AS gross_revenue', false)
                    ->join('bookings b', 'b.event_id = e.id', 'left')
                    ->where('e.deleted_at', null)
                    ->groupBy('e.id')
                    ->orderBy('gross_revenue', 'DESC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('e.event_date >=', $startDate);
                if ($endDate) $q->where('e.event_date <=', $endDate);
                return [
                    'title'   => 'Laporan Pendapatan per Acara',
                    'headers' => ['Nama Acara', 'Tanggal Acara', 'Transaksi Lunas', 'Pendapatan Tiket', 'Biaya Admin', 'Total Pendapatan'],
                    'rows'    => array_map(static fn($r) => [
                        $r['event_name'], indo_date($r['event_date']), (int) $r['paid_orders'],
                        rupiah($r['ticket_revenue']), rupiah($r['admin_revenue']), rupiah($r['gross_revenue']),
                    ], $q->get()->getResultArray()),
                ];

            case 'ticket_categories': // FR-065 Penjualan per kategori tiket
                $q = $this->db->table('ticket_categories tc')
                    ->select('e.event_name, tc.ticket_name, tc.price, tc.quota, tc.reserved_qty, tc.sold_qty,
                              (tc.quota - tc.reserved_qty - tc.sold_qty) AS available_qty,
                              (tc.sold_qty * tc.price) AS estimated_revenue', false)
                    ->join('events e', 'e.id = tc.event_id')
                    ->where('tc.deleted_at', null)
                    ->where('e.deleted_at', null)
                    ->orderBy('e.event_date', 'ASC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                return [
                    'title'   => 'Laporan Penjualan per Kategori Tiket',
                    'headers' => ['Acara', 'Kategori Tiket', 'Harga', 'Kuota', 'Reserved', 'Terjual', 'Sisa', 'Total Penjualan'],
                    'rows'    => array_map(static fn($r) => [
                        $r['event_name'], $r['ticket_name'], rupiah($r['price']),
                        (int) $r['quota'], (int) $r['reserved_qty'], (int) $r['sold_qty'],
                        max(0, (int) $r['available_qty']), rupiah($r['estimated_revenue']),
                    ], $q->get()->getResultArray()),
                ];

            case 'participants': // FR-066 Daftar peserta
                $q = $this->db->table('e_tickets et')
                    ->select('et.ticket_code, et.attendee_name, et.attendee_email, e.event_name, bi.ticket_name_snap, b.booking_code, et.status, et.issued_at')
                    ->join('booking_items bi', 'bi.id = et.booking_item_id')
                    ->join('bookings b', 'b.id = bi.booking_id')
                    ->join('events e', 'e.id = b.event_id')
                    ->orderBy('et.issued_at', 'DESC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('DATE(et.issued_at) >=', $startDate);
                if ($endDate) $q->where('DATE(et.issued_at) <=', $endDate);
                return [
                    'title'   => 'Laporan Daftar Peserta',
                    'headers' => ['Kode Tiket', 'Nama Peserta', 'Email', 'Acara', 'Kategori Tiket', 'Kode Booking', 'Status', 'Diterbitkan'],
                    'rows'    => array_map(static fn($r) => [
                        $r['ticket_code'], $r['attendee_name'], $r['attendee_email'],
                        $r['event_name'], $r['ticket_name_snap'], $r['booking_code'],
                        $r['status'], indo_date($r['issued_at'], true),
                    ], $q->get()->getResultArray()),
                ];

            case 'attendance': // FR-067 Kehadiran peserta
            default:
                $q = $this->db->table('check_ins ci')
                    ->select('e.event_name, et.ticket_code, et.attendee_name, bi.ticket_name_snap, u.name AS officer_name, ci.checkin_time, ci.status, ci.notes')
                    ->join('e_tickets et', 'et.id = ci.e_ticket_id')
                    ->join('booking_items bi', 'bi.id = et.booking_item_id')
                    ->join('bookings b', 'b.id = bi.booking_id')
                    ->join('events e', 'e.id = b.event_id')
                    ->join('users u', 'u.id = ci.officer_id')
                    ->orderBy('ci.checkin_time', 'DESC');
                if ($organizerId !== null) $q->where('e.organizer_id', $organizerId);
                if ($eventId) $q->where('e.id', $eventId);
                if ($startDate) $q->where('DATE(ci.checkin_time) >=', $startDate);
                if ($endDate) $q->where('DATE(ci.checkin_time) <=', $endDate);
                return [
                    'title'   => 'Laporan Kehadiran Peserta (Check-in)',
                    'headers' => ['Acara', 'Kode Tiket', 'Nama Peserta', 'Kategori Tiket', 'Petugas', 'Waktu Check-in', 'Status', 'Catatan'],
                    'rows'    => array_map(static fn($r) => [
                        $r['event_name'], $r['ticket_code'], $r['attendee_name'],
                        $r['ticket_name_snap'], $r['officer_name'], indo_date($r['checkin_time'], true),
                        ucfirst($r['status']), $r['notes'] ?? '-',
                    ], $q->get()->getResultArray()),
                ];
        }
    }

    /**
     * Render report as PDF binary string using Dompdf.
     */
    public function renderPdf(array $report, ?string $periodLabel = null): string
    {
        $html = view('reports/pdf_template', [
            'report'      => $report,
            'periodLabel' => $periodLabel ?? 'Semua Periode',
            'generatedAt' => indo_date(date('Y-m-d H:i:s'), true),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Render report as XLSX binary string using PhpSpreadsheet.
     */
    public function renderExcel(array $report): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan TIKETIN');

        // Title Row
        $colCount = count($report['headers']);
        $lastCol  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'TIKETIN - ' . $report['title']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('123B72');

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Dicetak pada: ' . date('d M Y H:i') . ' WIB');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true);

        // Header Row
        foreach ($report['headers'] as $idx => $header) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}4", $header);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '123B72']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);

        // Data Rows
        $rowNum = 5;
        foreach ($report['rows'] as $row) {
            foreach ($row as $idx => $val) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $val);
            }
            $rowNum++;
        }

        // Auto-size columns
        for ($i = 1; $i <= $colCount; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return (string) ob_get_clean();
    }
}
