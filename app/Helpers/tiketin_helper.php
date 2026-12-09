<?php

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('indo_date')) {
    function indo_date(?string $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $ts = strtotime($date);
        if (! $ts) {
            return $date;
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $formatted = date('d', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($withTime) {
            $formatted .= ', ' . date('H:i', $ts) . ' WIB';
        }
        return $formatted;
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            'Paid'      => 'bg-success-subtle text-success border border-success-subtle',
            'Valid'     => 'bg-success-subtle text-success border border-success-subtle',
            'active'    => 'bg-success-subtle text-success border border-success-subtle',
            'published' => 'bg-success-subtle text-success border border-success-subtle',
            'success'   => 'bg-success-subtle text-success border border-success-subtle',
            'Pending'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'draft'     => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'Used'      => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Expired'   => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Failed'    => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'rejected'  => 'bg-danger-subtle text-danger border border-danger-subtle',
            'inactive'  => 'bg-danger-subtle text-danger border border-danger-subtle',
            'archived'  => 'bg-dark-subtle text-dark border border-dark-subtle',
            'Refunded'  => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        ];
        $cls = $map[$status] ?? 'bg-secondary-subtle text-secondary';
        return '<span class="badge rounded-pill px-3 py-1 fw-semibold ' . $cls . '">' . esc(ucfirst($status)) . '</span>';
    }
}

if (! function_exists('app_setting')) {
    function app_setting(string $key, $default = null)
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                $db = \Config\Database::connect();
                $rows = $db->table('app_settings')->get()->getResultArray();
                foreach ($rows as $row) {
                    $cache[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable $e) {
                return $default;
            }
        }
        return $cache[$key] ?? $default;
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'super_admin'     => 'Super Admin',
            'event_organizer' => 'Event Organizer',
            'ticket_officer'  => 'Ticket Officer',
            'customer'        => 'Customer',
            default           => ucfirst((string) $role),
        };
    }
}
