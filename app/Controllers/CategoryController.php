<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Services\ActivityLogService;

class CategoryController extends BaseController
{
    public function index()
    {
        return view('admin/categories/index', [
            'title'      => 'Kategori Acara — TIKETIN',
            'categories' => (new EventCategoryModel())->getWithEventCount(),
        ]);
    }

    public function store()
    {
        $rules = [
            'category_name' => 'required|min_length[2]|max_length[100]',
            'icon'          => 'permit_empty|max_length[60]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $slug = url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 3);

        (new EventCategoryModel())->insert([
            'category_name' => $name,
            'slug'          => $slug,
            'icon'          => trim((string) ($this->request->getPost('icon') ?: 'bi-calendar-event')),
            'description'   => trim((string) $this->request->getPost('description')),
        ]);

        ActivityLogService::log($this->currentUserId(), 'category.create', "Menambahkan kategori acara: {$name}");

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new EventCategoryModel();
        if (! $model->find($id)) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $model->update($id, [
            'category_name' => $name,
            'icon'          => trim((string) ($this->request->getPost('icon') ?: 'bi-calendar-event')),
            'description'   => trim((string) $this->request->getPost('description')),
        ]);

        ActivityLogService::log($this->currentUserId(), 'category.update', "Memperbarui kategori acara #{$id}: {$name}");

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $model = new EventCategoryModel();
        $cat   = $model->find($id);
        if (! $cat) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }

        $model->delete($id);
        ActivityLogService::log($this->currentUserId(), 'category.delete', "Menghapus kategori acara #{$id}: {$cat['category_name']}");

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil dihapus.');
    }
}
