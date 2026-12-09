<?php

namespace App\Controllers;

use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Services\QRCodeService;
use Dompdf\Dompdf;
use Dompdf\Options;

class ETicketController extends BaseController
{
    /**
     * Customer My Tickets page (PRD FR-048, Section 9.2)
     */
    public function index()
    {
        $tickets   = (new ETicketModel())->getCustomerTickets($this->currentUserId());
        $qrService = new QRCodeService();

        foreach ($tickets as &$t) {
            $t['qr_data_uri'] = $qrService->generateDataUri($t['qr_token'], 5);
        }

        return view('customer/tickets/index', [
            'title'   => 'Tiket Saya (E-Ticket) — TIKETIN',
            'tickets' => $tickets,
        ]);
    }

    /**
     * Download single E-Ticket as PDF (PRD FR-049)
     */
    public function downloadPdf(string $code)
    {
        $ticket = (new ETicketModel())->findFullByCode($code);
        if (! $ticket) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('E-Ticket tidak ditemukan.');
        }

        $isOwner     = (int) $ticket['user_id'] === $this->currentUserId();
        $isOrganizer = $this->isOrganizer() && (int) $ticket['organizer_id'] === $this->currentUserId();
        if (! $isOwner && ! $this->isSuperAdmin() && ! $isOrganizer) {
            return redirect()->to('/customer/tickets')->with('error', 'Anda tidak memiliki akses ke e-ticket ini.');
        }

        $qrDataUri = (new QRCodeService())->generateDataUri($ticket['qr_token'], 7);

        $html = view('customer/tickets/pdf', [
            'ticket'    => $ticket,
            'qrDataUri' => $qrDataUri,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="TIKETIN-' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($dompdf->output());
    }

    /**
     * Admin / Organizer E-Tickets & Peserta Management Table (PRD Section 9.3)
     */
    public function adminIndex()
    {
        $organizerId = $this->organizerScopeId();
        $eventId     = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $tickets = (new ETicketModel())->getManagedTickets($organizerId, $eventId);
        $events  = (new EventModel())->getManagedEvents($organizerId);

        return view('admin/etickets/index', [
            'title'           => 'Data E-Ticket & Peserta — TIKETIN',
            'tickets'         => $tickets,
            'events'          => $events,
            'selectedEventId' => $eventId,
        ]);
    }
}
