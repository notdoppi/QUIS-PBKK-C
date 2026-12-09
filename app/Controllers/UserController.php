<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;

class UserController extends BaseController
{
    public function index()
    {
        $roleFilter = $this->request->getGet('role') ?: null;
        $search     = trim((string) $this->request->getGet('q')) ?: null;

        return view('admin/users/index', [
            'title'        => 'Kelola Pengguna — TIKETIN',
            'users'        => (new UserModel())->getAllWithRoles($roleFilter, $search),
            'roles'        => (new RoleModel())->findAll(),
            'selectedRole' => $roleFilter,
            'search'       => $search,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'role_id'  => 'required|integer',
            'password' => 'required|min_length[6]',
            'status'   => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        (new UserModel())->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => $email,
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'status'   => $this->request->getPost('status'),
        ]);

        ActivityLogService::log($this->currentUserId(), 'user.create', "Menambahkan akun pengguna baru: {$email}");

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $rules = [
            'name'    => 'required|min_length[3]|max_length[120]',
            'email'   => "required|valid_email|is_unique[users.email,id,{$id}]",
            'role_id' => 'required|integer',
            'status'  => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'role_id' => (int) $this->request->getPost('role_id'),
            'name'    => trim((string) $this->request->getPost('name')),
            'email'   => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'   => trim((string) $this->request->getPost('phone')),
            'status'  => $this->request->getPost('status'),
        ];

        $newPassword = (string) $this->request->getPost('password');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                return redirect()->back()->with('error', 'Password baru minimal 6 karakter.');
            }
            $data['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        $userModel->update($id, $data);
        ActivityLogService::log($this->currentUserId(), 'user.update', "Memperbarui pengguna #{$id} ({$data['email']})");

        return redirect()->to('/admin/users')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        if ($id === $this->currentUserId()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $next = $user['status'] === 'active' ? 'inactive' : 'active';
        $userModel->update($id, ['status' => $next]);

        ActivityLogService::log($this->currentUserId(), 'user.status', "Mengubah status akun {$user['email']} menjadi {$next}");

        return redirect()->to('/admin/users')->with('success', "Status akun {$user['name']} diubah menjadi {$next}.");
    }

    public function delete(int $id)
    {
        if ($id === $this->currentUserId()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $userModel->delete($id);
        ActivityLogService::log($this->currentUserId(), 'user.delete', "Menghapus pengguna #{$id} ({$user['email']})");

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil dihapus.');
    }
}
