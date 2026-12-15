<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// -------------------------------------------------------------------------
// Public Routes (PRD Section 10.1 & 10.2)
// -------------------------------------------------------------------------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// -------------------------------------------------------------------------
// Authentication Routes
// -------------------------------------------------------------------------
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');
if (ENVIRONMENT !== 'production') {
    $routes->get('forgot-password', 'AuthController::forgotPassword');
    $routes->post('auth/forgot-password', 'AuthController::processForgotPassword');
    $routes->get('reset-password/(:segment)', 'AuthController::resetPassword/$1');
    $routes->post('auth/reset-password/(:segment)', 'AuthController::processResetPassword/$1');
}

// -------------------------------------------------------------------------
// Customer Portal Routes (Authenticated)
// -------------------------------------------------------------------------
$routes->group('customer', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::customer');
    $routes->get('profile', 'DashboardController::profile');
    $routes->post('profile', 'DashboardController::updateProfile');
    $routes->post('profile/password', 'DashboardController::updatePassword');

    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    $routes->post('payments', 'PaymentController::store');
    $routes->post('payments/simulate', 'PaymentController::simulateGatewayCallback');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::downloadPdf/$1');
});

// -------------------------------------------------------------------------
// Management Portal — Super Admin & Event Organizer
// -------------------------------------------------------------------------
$routes->group('admin', ['filter' => 'role:super_admin,event_organizer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::admin');

    // Events Management
    $routes->get('events', 'EventController::adminIndex');
    $routes->get('events/create', 'EventController::create');
    $routes->post('events', 'EventController::store');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->post('events/(:num)', 'EventController::update/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->post('events/(:num)/delete', 'EventController::delete/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');

    // Ticket Categories Management
    $routes->get('tickets', 'TicketController::index');
    $routes->post('tickets', 'TicketController::store');
    $routes->post('tickets/(:num)', 'TicketController::update/$1');
    $routes->post('tickets/(:num)/delete', 'TicketController::delete/$1');

    // Bookings Management
    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->post('bookings/expire-overdue', 'BookingController::expireOverdue');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    // Payments Management
    $routes->get('payments', 'PaymentController::index');
    $routes->post('payments/(:num)/verify', 'PaymentController::verify/$1');
    $routes->post('payments/(:num)/refund', 'PaymentController::refund/$1');

    // E-Tickets & Peserta Management
    $routes->get('etickets', 'ETicketController::adminIndex');

    // Reports & Export (PDF & Excel)
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/(:alpha)', 'ReportController::export/$1');
});

// -------------------------------------------------------------------------
// Super Admin Only Routes (Users, Event Categories, Settings)
// -------------------------------------------------------------------------
$routes->group('admin', ['filter' => 'role:super_admin'], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->post('users', 'UserController::store');
    $routes->post('users/(:num)', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle', 'UserController::toggleStatus/$1');
    $routes->post('users/(:num)/delete', 'UserController::delete/$1');

    $routes->get('categories', 'CategoryController::index');
    $routes->post('categories', 'CategoryController::store');
    $routes->post('categories/(:num)', 'CategoryController::update/$1');
    $routes->post('categories/(:num)/delete', 'CategoryController::delete/$1');

    $routes->get('settings', 'SettingController::index');
    $routes->post('settings', 'SettingController::update');
});

// -------------------------------------------------------------------------
// QR Check-in & Validation Routes (Super Admin, Organizer, Ticket Officer)
// -------------------------------------------------------------------------
$routes->group('admin', ['filter' => 'role:super_admin,event_organizer,ticket_officer'], static function ($routes) {
    $routes->get('checkin', 'ValidationController::index');
    $routes->post('checkin/verify', 'ValidationController::verify');
});

// -------------------------------------------------------------------------
// Payment Gateway Webhook (No Auth / No CSRF — Verified via HMAC Signature)
// -------------------------------------------------------------------------
$routes->post('webhooks/payment', 'PaymentController::webhook');
