<?php

namespace App\Services;

use App\Models\ActivityLogModel;

class ActivityLogService
{
    public static function log(?int $userId, string $activity, string $description, ?string $ip = null): void
    {
        try {
            $request = service('request');
            $ipAddr  = $ip ?? (method_exists($request, 'getIPAddress') ? $request->getIPAddress() : '127.0.0.1');
            (new ActivityLogModel())->insert([
                'user_id'     => $userId,
                'activity'    => $activity,
                'description' => $description,
                'ip_address'  => $ipAddr,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ActivityLogService error: ' . $e->getMessage());
        }
    }
}
