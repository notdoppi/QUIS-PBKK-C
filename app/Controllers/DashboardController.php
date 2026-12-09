<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;
use App\Services\BookingService;
use App\Services\ReportService;

class DashboardController extends BaseController
{
    /**
     * Admin & Event Organizer Management Dashboard (PRD Section 9.3 & 9.4)
     */
    public function admin()
    {
        (new BookingService())->expireOverdueBookings();

        $organizerId = $this->organizerScopeId();
        $stats       = (new ReportService())->getDashboardStats($organizerId);

        return view('admin/dashboard', [
            'title'       => $organizerId ? 'Dashboard Event Organizer — TIKETIN' : 'Dashboard Super Admin — TIKETIN',
            'stats'       => $stats,
            'isOrganizer' => $organizerId !== null,
        ]);
    }

    /**
     * Customer Dashboard (PRD Section 9.2)
     */
    public function customer()
    {
        (new BookingService())->expireOverdueBookings();

        $userId   = $this->currentUserId();
        $bookings = (new BookingModel())->getCustomerBookings($userId);
        $tickets  = (new ETicketModel())->getCustomerTickets($userId);

        $paidCount    = count(array_filter($bookings, static fn($b) => $b['status'] === 'Paid'));
        $pendingCount = count(array_filter($bookings, static fn($b) => $b['status'] === 'Pending'));
        $validTickets = count(array_filter($tickets, static fn($t) => $t['status'] === 'Valid'));

        return view('customer/dashboard', [
            'title'        => 'Dashboard Pelanggan — TIKETIN',
            'bookings'     => array_slice($bookings, 0, 5),
            'tickets'      => array_slice($tickets, 0, 4),
            'totalOrders'  => count($bookings),
            'paidCount'    => $paidCount,
            'pendingCount' => $pendingCount,
            'validTickets' => $validTickets,
        ]);
    }

    /**
     * Customer Profile & Password & Activity History (PRD Section 9.2)
     */
    public function profile()
    {
        $userId = $this->currentUserId();
        $user   = (new UserModel())->findWithRole($userId);
        $logs   = (new ActivityLogModel())->getRecent($userId, 15);

        return view('customer/profile', [
            'title' => 'Profil Saya — TIKETIN',
            'user'  => $user,
            'logs'  => $logs,
        ]);
    }

    public function updateProfile()
    {
        $userId = $this->currentUserId();
        $rules = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name  = trim((string) $this->request->getPost('name'));
        $phone = trim((string) $this->request->getPost('phone'));

        (new UserModel())->update($userId, [
            'name'  => $name,
            'phone' => $phone,
        ]);
        session()->set('user_name', $name);

        ActivityLogService::log($userId, 'profile.update', 'Memperbarui informasi profil akun.');

        return redirect()->to('/customer/profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword()
    {
        $userId = $this->currentUserId();
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[6]',
            'confirm_password' => 'required|matches[new_password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        $userModel->update($userId, [
            'password' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_BCRYPT),
        ]);

        ActivityLogService::log($userId, 'profile.password', 'Mengubah kata sandi akun.');

        return redirect()->to('/customer/profile')->with('success', 'Kata sandi berhasil diubah.');
    }
}
