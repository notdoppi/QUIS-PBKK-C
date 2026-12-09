<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Services\BookingService;

class HomeController extends BaseController
{
    public function index()
    {
        // Clean up overdue bookings so displayed ticket stock is always accurate
        (new BookingService())->expireOverdueBookings();

        $eventModel    = new EventModel();
        $categoryModel = new EventCategoryModel();

        $popularEvents = $eventModel->getPublishedEvents(null, null, 'popular', 3, false);
        $latestEvents  = $eventModel->getPublishedEvents(null, null, 'latest', 6, false);
        $categories    = $categoryModel->getWithEventCount();

        $db = \Config\Database::connect();
        $stats = [
            'events'    => $db->table('events')->where('status', 'published')->where('deleted_at', null)->countAllResults(),
            'tickets'   => (int) ($db->table('ticket_categories')->selectSum('sold_qty')->get()->getRowArray()['sold_qty'] ?? 0),
            'customers' => $db->table('users')->where('role_id', 4)->where('deleted_at', null)->countAllResults(),
        ];

        return view('home/index', [
            'title'         => 'TIKETIN — Pesan Tiket Acara Favoritmu Secara Instan',
            'popularEvents' => $popularEvents,
            'latestEvents'  => $latestEvents,
            'categories'    => $categories,
            'stats'         => $stats,
        ]);
    }
}
