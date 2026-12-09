<?php

namespace App\Controllers;

use App\Models\CheckInModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Services\TicketService;

class ValidationController extends BaseController
{
    /**
     * QR Code Validation & Check-in Scanner Page for Officer / Organizer / Super Admin (PRD 4.7 & 9.4)
     */
    public function index()
    {
        $role   = $this->currentRole();
        $userId = $this->currentUserId();

        $eventModel = new EventModel();
        if ($role === 'super_admin') {
            $events = $eventModel->orderBy('event_date', 'ASC')->findAll();
            $history = (new CheckInModel())->getHistory(null, null, null, 50);
        } elseif ($role === 'event_organizer') {
            $events = $eventModel->where('organizer_id', $userId)->orderBy('event_date', 'ASC')->findAll();
            $history = (new CheckInModel())->getHistory($userId, null, null, 50);
        } else {
            // ticket_officer: only assigned events
            $assignedIds = (new EventOfficerModel())->getAssignedEventIds($userId);
            $events = ! empty($assignedIds)
                ? $eventModel->whereIn('id', $assignedIds)->orderBy('event_date', 'ASC')->findAll()
                : [];
            $history = (new CheckInModel())->getHistory(null, $userId, null, 50);
        }

        // Quick attendance recap for selected or all accessible events
        $selectedEventId = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;
        $db = \Config\Database::connect();
        $recapQ = $db->table('e_tickets et')
            ->select("COUNT(*) AS total_issued,
                      SUM(CASE WHEN et.status = 'Used' THEN 1 ELSE 0 END) AS checked_in,
                      SUM(CASE WHEN et.status = 'Valid' THEN 1 ELSE 0 END) AS remaining", false)
            ->join('booking_items bi', 'bi.id = et.booking_item_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id');

        if ($selectedEventId) {
            $recapQ->where('e.id', $selectedEventId);
        } elseif ($role === 'event_organizer') {
            $recapQ->where('e.organizer_id', $userId);
        } elseif ($role === 'ticket_officer') {
            $ids = (new EventOfficerModel())->getAssignedEventIds($userId);
            $recapQ->whereIn('e.id', ! empty($ids) ? $ids : [0]);
        }
        $recap = $recapQ->get()->getRowArray();

        return view('admin/checkin/index', [
            'title'           => 'Validasi QR & Check-in Peserta — TIKETIN',
            'events'          => $events,
            'selectedEventId' => $selectedEventId,
            'history'         => $history,
            'recap'           => [
                'total_issued' => (int) ($recap['total_issued'] ?? 0),
                'checked_in'   => (int) ($recap['checked_in'] ?? 0),
                'remaining'    => (int) ($recap['remaining'] ?? 0),
            ],
        ]);
    }

    /**
     * AJAX / Form Endpoint to Validate QR Token or Ticket Code atomically
     */
    public function verify()
    {
        $isJson  = str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'application/json');
        $payload = $isJson ? (array) $this->request->getJSON(true) : [];

        $code    = (string) ($this->request->getPost('code') ?? ($payload['code'] ?? ''));
        $eventId = $this->request->getPost('event_id') ?? ($payload['event_id'] ?? null);
        $eventId = ($eventId !== null && $eventId !== '') ? (int) $eventId : null;

        try {
            $result = (new TicketService())->validateAndCheckIn(
                $code,
                $this->currentUserId(),
                $this->currentRole(),
                $eventId
            );

            if ($this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json')) {
                return $this->response->setJSON(array_merge($result, [
                    'csrf_hash' => csrf_hash(),
                ]));
            }

            return redirect()->back()->with($result['valid'] ? 'success' : 'error', $result['message']);
        } catch (\Throwable $e) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'valid'     => false,
                    'message'   => 'Kesalahan server: ' . $e->getMessage(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
