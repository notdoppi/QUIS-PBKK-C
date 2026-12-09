<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\SettingModel;
use App\Services\ActivityLogService;

class SettingController extends BaseController
{
    public function index()
    {
        return view('admin/settings/index', [
            'title'    => 'Pengaturan & Audit Log — TIKETIN',
            'settings' => (new SettingModel())->getAllMap(),
            'logs'     => (new ActivityLogModel())->getRecent(null, 50),
        ]);
    }

    public function update()
    {
        $model = new SettingModel();
        $keys  = ['app_name', 'app_tagline', 'admin_fee', 'booking_expiry_minutes', 'support_email', 'support_phone'];

        foreach ($keys as $key) {
            $val = trim((string) $this->request->getPost($key));
            if ($key === 'admin_fee') {
                $val = (string) max(0, (int) $val);
            }
            if ($key === 'booking_expiry_minutes') {
                $val = (string) max(5, min(1440, (int) $val));
            }
            $model->upsert($key, $val);
        }

        ActivityLogService::log($this->currentUserId(), 'settings.update', 'Memperbarui konfigurasi aplikasi TIKETIN.');

        return redirect()->to('/admin/settings')->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
