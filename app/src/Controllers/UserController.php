<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Auth, HttpException, Input, Session, View};
use Volta\Repositories\{ActivityRepository, UserRepository};

final class UserController
{
    private const BLANK = ['id' => 0, 'username' => '', 'full_name' => '', 'email' => '', 'role' => 'staff', 'is_active' => 1];

    public function index(): void
    {
        View::render('admin/users', ['title' => 'Tài khoản', 'users' => UserRepository::all()], 'admin');
    }

    public function create(): void
    {
        $this->form(self::BLANK, []);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validated(self::BLANK);
        if ($errors) {
            $this->form($data + self::BLANK, $errors, 422);
            return;
        }
        $id = UserRepository::create($data);
        ActivityRepository::record('create', 'user', $id, "Thêm tài khoản {$data['username']} ({$data['role']})");
        $this->done('Đã thêm tài khoản ' . $data['username'] . '.');
    }

    public function edit(string $id): void
    {
        $this->form($this->findOrFail((int) $id), []);
    }

    public function update(string $id): void
    {
        $user = $this->findOrFail((int) $id);
        [$data, $errors] = $this->validated($user);
        if ($errors) {
            $this->form($data + $user, $errors, 422);
            return;
        }
        UserRepository::update((int) $id, $data);
        if ($data['password'] !== '') {
            UserRepository::setPassword((int) $id, $data['password']);
            if ((int) $id === (int) Auth::user()['id']) {
                Auth::login(UserRepository::find((int) $id));
            }
        }
        ActivityRepository::record('update', 'user', (int) $id, "Sửa tài khoản {$user['username']} ({$data['role']}, " . ($data['is_active'] ? 'đang hoạt động' : 'đã khóa') . ($data['password'] !== '' ? ', đặt lại mật khẩu' : '') . ')');
        $this->done('Đã lưu tài khoản ' . $user['username'] . '.');
    }

    public function destroy(string $id): void
    {
        $user = $this->findOrFail((int) $id);
        if ((int) $id === (int) Auth::user()['id']) {
            Session::flash('error', 'Bạn không thể xóa tài khoản đang đăng nhập.');
            View::redirect('/quan-tri/tai-khoan');
        }
        UserRepository::delete((int) $id);
        ActivityRepository::record('delete', 'user', (int) $id, 'Xóa tài khoản ' . $user['username']);
        $this->done('Đã xóa tài khoản ' . $user['username'] . '.');
    }

    private function done(string $message): never
    {
        Session::flash('ok', $message);
        View::redirect('/quan-tri/tai-khoan');
    }

    private function form(array $user, array $errors, int $status = 200): void
    {
        View::render('admin/user-form', ['title' => $user['id'] ? 'Sửa tài khoản' : 'Thêm tài khoản', 'account' => $user, 'errors' => $errors], 'admin', $status);
    }

    private function validated(array $current): array
    {
        $input = new Input($_POST);
        $isNew = !$current['id'];
        $data = [
            'username' => $isNew ? mb_strtolower($input->text('username', 'tên đăng nhập', 3, 40)) : $current['username'],
            'full_name' => $input->text('full_name', 'họ tên', 2, 120),
            'email' => $input->email('email'),
            'role' => $input->choice('role', 'vai trò', ['admin', 'staff']),
            'is_active' => $input->raw('is_active') === '1' ? 1 : 0,
            'password' => $isNew || ($_POST['password'] ?? '') !== '' ? $input->password('password') : '',
        ];
        if ($isNew && !isset($input->errors['username']) && !preg_match('/^[a-z0-9._-]+$/', $data['username'])) {
            $input->errors['username'] = 'Tên đăng nhập chỉ gồm chữ không dấu, số, dấu chấm và gạch ngang.';
        }
        $taken = UserRepository::taken($data['username'], $data['email'], (int) $current['id']);
        if ($taken && !isset($input->errors[$taken])) {
            $input->errors[$taken] = $taken === 'username' ? 'Tên đăng nhập này đã có người dùng.' : 'Email này đã gắn với tài khoản khác.';
        }
        $losesAdmin = !$isNew && $current['role'] === 'admin' && ($data['role'] !== 'admin' || !$data['is_active']);
        if ($losesAdmin && ((int) $current['id'] === (int) Auth::user()['id'] || UserRepository::otherActiveAdmins((int) $current['id']) === 0)) {
            $input->errors['role'] = 'Không thể hạ quyền hoặc khóa tài khoản này vì bạn đang dùng nó hoặc nó là quản trị viên cuối cùng.';
        }
        return [$data, $input->errors];
    }

    private function findOrFail(int $id): array
    {
        return UserRepository::find($id) ?? throw new HttpException(404, 'Tài khoản này không còn trong hệ thống.');
    }
}
