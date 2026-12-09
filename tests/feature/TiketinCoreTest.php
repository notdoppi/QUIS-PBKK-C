<?php

namespace Tests\Feature;

use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use App\Services\ReportService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class TiketinCoreTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = 'App\Database\Seeds\TiketinSeeder';

    protected function setUp(): void
    {
        parent::setUp();
        helper(['tiketin', 'url']);
    }

    public function testEndToEndBookingPaymentWebhookEticketAndCheckIn(): void
    {
        $bookingService = new BookingService();
        $paymentService = new PaymentService();
        $ticketService  = new TicketService();
        $qrService      = new QRCodeService();

        // 1. Check initial stock of Ticket Category #1 (Early Bird Festival: quota 150, reserved 0, sold 3)
        $before = $this->db->table('ticket_categories')->where('id', 1)->get()->getRowArray();
        $this->assertSame(150, (int) $before['quota']);
        $this->assertSame(3, (int) $before['sold_qty']);
        $this->assertSame(0, (int) $before['reserved_qty']);

        // 2. Create Booking for 2 tickets
        $booking = $bookingService->createBooking(
            5, // Customer Alya
            1, // Soundwave Event
            [['ticket_category_id' => 1, 'quantity' => 2]],
            [
                'customer_name'  => 'Alya Test',
                'customer_email' => 'customer@tiketin.id',
                'customer_phone' => '08123456789',
            ]
        );
        $this->assertSame('Pending', $booking['status']);
        $this->assertEquals(305000.0, (float) $booking['total_amount']); // 2 * 150000 + 5000 admin fee

        // Verify reserved_qty increased by 2
        $afterReserve = $this->db->table('ticket_categories')->where('id', 1)->get()->getRowArray();
        $this->assertSame(2, (int) $afterReserve['reserved_qty']);
        $this->assertSame(3, (int) $afterReserve['sold_qty']);

        // 3. Create Payment
        $payment = $paymentService->createPayment((int) $booking['id'], 'QRIS');
        $this->assertSame('Pending', $payment['payment_status']);

        // 4. Reject Webhook with Invalid Signature
        $payload = json_encode([
            'gateway_event_id'  => 'GW-TEST-001',
            'payment_reference' => $payment['payment_reference'],
            'status'            => 'Paid',
            'amount'            => (float) $payment['amount'],
        ]);
        $badRes = $paymentService->handleWebhook($payload, 'invalid_sig');
        $this->assertFalse($badRes['ok']);
        $this->assertSame(401, $badRes['code']);

        // 5. Accept Webhook with Valid HMAC-SHA256 Signature
        $validSig = $paymentService->generateSignature($payload);
        $goodRes  = $paymentService->handleWebhook($payload, $validSig);
        $this->assertTrue($goodRes['ok']);
        $this->assertSame(200, $goodRes['code']);

        // Verify stock moved from reserved_qty -> sold_qty
        $afterPaid = $this->db->table('ticket_categories')->where('id', 1)->get()->getRowArray();
        $this->assertSame(0, (int) $afterPaid['reserved_qty']);
        $this->assertSame(5, (int) $afterPaid['sold_qty']);

        // 6. Replay same Webhook -> Idempotent (no duplicate tickets or stock drift!)
        $replayRes = $paymentService->handleWebhook($payload, $validSig);
        $this->assertTrue($replayRes['ok']);
        $this->assertTrue($replayRes['idempotent'] ?? false);

        // Verify exactly 2 E-Tickets issued with unique QR tokens
        $item = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getRowArray();
        $tickets = $this->db->table('e_tickets')->where('booking_item_id', $item['id'])->get()->getResultArray();
        $this->assertCount(2, $tickets);
        $this->assertNotEquals($tickets[0]['qr_token'], $tickets[1]['qr_token']);

        // Verify QR Code PNG generation works
        $qrUri = $qrService->generateDataUri($tickets[0]['qr_token']);
        $this->assertStringStartsWith('data:image/png;base64,', $qrUri);

        // 7. Officer validates valid ticket -> Check-in succeeds
        $firstScan = $ticketService->validateAndCheckIn($tickets[0]['qr_token'], 4, 'ticket_officer', 1);
        $this->assertTrue($firstScan['valid']);

        // 8. Re-scanning same ticket -> Rejected!
        $secondScan = $ticketService->validateAndCheckIn($tickets[0]['qr_token'], 4, 'ticket_officer', 1);
        $this->assertFalse($secondScan['valid']);
        $this->assertStringContainsString('sudah pernah digunakan', $secondScan['message']);
    }

    public function testExpiredBookingReleasesReservedStock(): void
    {
        $bookingService = new BookingService();

        $before = $this->db->table('ticket_categories')->where('id', 4)->get()->getRowArray();
        $booking = $bookingService->createBooking(
            5,
            2,
            [['ticket_category_id' => 4, 'quantity' => 2]],
            ['customer_name' => 'Alya', 'customer_email' => 'customer@tiketin.id']
        );

        // Force expired_at into the past
        $this->db->table('bookings')->where('id', $booking['id'])->update([
            'expired_at' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
        ]);

        $expiredCount = $bookingService->expireOverdueBookings();
        $this->assertGreaterThanOrEqual(1, $expiredCount);

        $updatedBooking = $this->db->table('bookings')->where('id', $booking['id'])->get()->getRowArray();
        $this->assertSame('Expired', $updatedBooking['status']);

        $after = $this->db->table('ticket_categories')->where('id', 4)->get()->getRowArray();
        $this->assertSame((int) $before['reserved_qty'], (int) $after['reserved_qty']);
    }

    public function testOversellingIsPrevented(): void
    {
        $this->expectException(\RuntimeException::class);
        $bookingService = new BookingService();
        // Ticket category #3 has max_per_order = 2; request 500 -> rejected
        $bookingService->createBooking(
            5,
            1,
            [['ticket_category_id' => 3, 'quantity' => 500]],
            ['customer_name' => 'Alya', 'customer_email' => 'customer@tiketin.id']
        );
    }

    public function testReportingPdfAndExcelGeneration(): void
    {
        $reportService = new ReportService();
        $report = $reportService->getReportData('sales');
        $this->assertNotEmpty($report['rows']);

        $pdf = $reportService->renderPdf($report);
        $this->assertStringStartsWith('%PDF-', $pdf);

        $xlsx = $reportService->renderExcel($report);
        $this->assertStringStartsWith('PK', $xlsx); // ZIP/XLSX magic header
    }
}
