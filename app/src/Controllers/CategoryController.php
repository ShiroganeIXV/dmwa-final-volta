<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Cache, HttpException, Input, Session, View};
use Volta\Repositories\{ActivityRepository, CategoryRepository};

final class CategoryController
{
    public function index(): void
    {
        View::render('admin/categories', ['title' => 'Danh mục', 'categories' => CategoryRepository::all()], 'admin');
    }

    public function create(): void
    {
        $this->form(['id' => 0, 'name' => '', 'description' => ''], []);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validated(0);
        if ($errors) {
            $this->form($data + ['id' => 0], $errors, 422);
            return;
        }
        $id = CategoryRepository::create($data['name'], slugify($data['name']), $data['description']);
        ActivityRepository::record('create', 'category', $id, 'Thêm danh mục ' . $data['name']);
        $this->done('Đã thêm danh mục ' . $data['name'] . '.');
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id), []);
    }

    public function update(string $id): void
    {
        $category = $this->findOrFail((int) $id);
        [$data, $errors] = $this->validated((int) $id);
        if ($errors) {
            $this->form($data + $category, $errors, 422);
            return;
        }
        CategoryRepository::update((int) $id, $data['name'], slugify($data['name']), $data['description']);
        ActivityRepository::record('update', 'category', (int) $id, "Sửa danh mục {$category['name']} thành {$data['name']}");
        $this->done('Đã lưu danh mục.');
    }

    public function destroy(string $id): void
    {
        $category = $this->findOrFail((int) $id);
        $count = CategoryRepository::productCount((int) $id);
        if ($count > 0) {
            Session::flash('error', "Danh mục {$category['name']} đang có $count sản phẩm. Hãy chuyển sản phẩm sang danh mục khác trước khi xóa.");
            View::redirect('/quan-tri/danh-muc');
        }
        CategoryRepository::delete((int) $id);
        ActivityRepository::record('delete', 'category', (int) $id, 'Xóa danh mục ' . $category['name']);
        $this->done('Đã xóa danh mục ' . $category['name'] . '.');
    }

    private function done(string $message): never
    {
        Cache::flush();
        Session::flash('ok', $message);
        View::redirect('/quan-tri/danh-muc');
    }

    private function form(array $category, array $errors, int $status = 200): void
    {
        View::render('admin/category-form', ['title' => $category['id'] ? 'Sửa danh mục' : 'Thêm danh mục', 'category' => $category, 'errors' => $errors], 'admin', $status);
    }

    private function validated(int $exceptId): array
    {
        $input = new Input($_POST);
        $data = ['name' => $input->text('name', 'tên danh mục', 2, 100), 'description' => $input->text('description', 'mô tả', 0, 500)];
        if (!isset($input->errors['name'])) {
            $slug = slugify($data['name']);
            if ($slug === '') {
                $input->errors['name'] = 'Tên danh mục cần có chữ hoặc số.';
            } elseif (CategoryRepository::nameTaken($data['name'], $slug, $exceptId)) {
                $input->errors['name'] = 'Đã có danh mục trùng tên.';
            }
        }
        return [$data, $input->errors];
    }

    private function findOrFail(int $id): array
    {
        return CategoryRepository::find($id) ?? throw new HttpException(404, 'Danh mục này không còn trong hệ thống.');
    }
}
