<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to($this->redirectByRole(session()->get('role_name')));
        }
        return view('auth/login', ['title' => 'Masuk — TIKETIN']);
    }

    public function processLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        if (! $user || ! password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi salah.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        session()->regenerate(true);
        session()->set([
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'role_id'    => (int) $user['role_id'],
            'role_name'  => $user['role_name'],
        ]);

        ActivityLogService::log((int) $user['id'], 'auth.login', "Login berhasil sebagai {$user['role_name']}");

        $intended = session()->get('redirect_url');
        session()->remove('redirect_url');

        if ($intended && str_starts_with($intended, base_url())) {
            return redirect()->to($intended)->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        }

        return redirect()->to($this->redirectByRole($user['role_name']))
            ->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function register()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to($this->redirectByRole(session()->get('role_name')));
        }
        return view('auth/register', ['title' => 'Daftar Akun — TIKETIN']);
    }

    public function processRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'phone'            => 'permit_empty|min_length[8]|max_length[25]',
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role = (new RoleModel())->where('role_name', 'customer')->first();
        $userModel = new UserModel();
        $userId = $userModel->insert([
            'role_id'  => $role ? $role['id'] : 4,
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'status'   => 'active',
        ]);

        ActivityLogService::log((int) $userId, 'auth.register', 'Registrasi akun customer baru.');

        return redirect()->to('/login')->with('success', 'Registrasi berhasil! Silakan login menggunakan akun Anda.');
    }

    public function logout()
    {
        $uid = $this->currentUserId();
        if ($uid) {
            ActivityLogService::log($uid, 'auth.logout', 'Pengguna logout dari sistem.');
        }
        session()->destroy();
        return redirect()->to('/')->with('success', 'Anda telah berhasil keluar.');
    }

    public function forgotPassword()
    {
        return view('auth/forgot_password', ['title' => 'Lupa Kata Sandi — TIKETIN']);
    }

    public function processForgotPassword()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = new UserModel();
        $user = $userModel->where('email', $email)->first();

        if (! $user) {
            return redirect()->back()->with('error', 'Email tidak terdaftar pada sistem.');
        }

        $token = bin2hex(random_bytes(20));
        $userModel->update($user['id'], [
            'reset_token'      => $token,
            'reset_expires_at' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
        ]);

        ActivityLogService::log((int) $user['id'], 'auth.forgot_password', 'Meminta token reset password.');

        // In local development, display direct reset link for convenience
        return redirect()->to('/forgot-password')
            ->with('success', 'Tautan reset kata sandi telah dibuat (berlaku 30 menit).')
            ->with('reset_link', site_url('reset-password/' . $token));
    }

    public function resetPassword(string $token)
    {
        $user = (new UserModel())
            ->where('reset_token', $token)
            ->where('reset_expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $user) {
            return redirect()->to('/forgot-password')->with('error', 'Token reset kata sandi tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset_password', [
            'title' => 'Reset Kata Sandi — TIKETIN',
            'token' => $token,
            'email' => $user['email'],
        ]);
    }

    public function processResetPassword(string $token)
    {
        $rules = [
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user = $userModel
            ->where('reset_token', $token)
            ->where('reset_expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $user) {
            return redirect()->to('/forgot-password')->with('error', 'Token reset tidak valid atau sudah kedaluwarsa.');
        }

        $userModel->update($user['id'], [
            'password'         => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'reset_token'      => null,
            'reset_expires_at' => null,
        ]);

        ActivityLogService::log((int) $user['id'], 'auth.reset_password', 'Berhasil mereset kata sandi.');

        return redirect()->to('/login')->with('success', 'Kata sandi berhasil diperbarui! Silakan login.');
    }

    protected function redirectByRole(?string $role): string
    {
        return match ($role) {
            'super_admin', 'event_organizer' => '/admin/dashboard',
            'ticket_officer'                 => '/admin/checkin',
            default                          => '/customer/dashboard',
        };
    }
}
