<?php

declare(strict_types=1);

namespace Volta\Controllers;

use Volta\Core\{Auth, Input, Logger, Session, View};
use Volta\Repositories\{ActivityRepository, UserRepository};
use Volta\Services\LoginGuard;

final class AuthController
{
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$M1lHTjI2VDF4S0ZpdFo3eA$XGj9IldRhEmT2kXVP81+XyI0D78WrPvYJ3TD5NyjgEU';

    public function form(): void
    {
        if (Auth::user()) {
            View::redirect('/quan-tri');
        }
        $this->show('', null);
    }

    public function login(): void
    {
        $input = new Input($_POST);
        $username = mb_strtolower(mb_substr($input->raw('username'), 0, 40));
        $password = is_string($_POST['password'] ?? null) ? substr($_POST['password'], 0, 512) : '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($username === '' || $password === '') {
            $this->show($username, 'Hãy nhập tên đăng nhập và mật khẩu.', 422);
            return;
        }
        $locked = LoginGuard::minutesLocked($username, $ip);
        if ($locked > 0) {
            Logger::warning('dang_nhap_bi_khoa', ['username' => $username]);
            $this->show($username, "Đăng nhập sai quá nhiều lần. Hãy thử lại sau $locked phút.", 429);
            return;
        }
        $user = UserRepository::findByUsername($username);
        $matches = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);
        if (!$user || !$matches || (int) $user['is_active'] !== 1) {
            $left = LoginGuard::recordFailure($username, $ip);
            Logger::warning('dang_nhap_that_bai', ['username' => $username, 'con_lai' => $left]);
            $this->show($username, 'Tên đăng nhập hoặc mật khẩu chưa đúng.' . ($left > 0 ? " Còn $left lần thử." : ' Tài khoản tạm khóa ' . LoginGuard::WINDOW_MINUTES . ' phút.'), 422);
            return;
        }
        LoginGuard::clear($username, $ip);
        Auth::login($user);
        UserRepository::touchLogin((int) $user['id']);
        ActivityRepository::record('login', 'session', null, 'Đăng nhập trang quản trị');
        Logger::info('dang_nhap', ['username' => $username]);
        View::redirect('/quan-tri');
    }

    public function logout(): void
    {
        ActivityRepository::record('logout', 'session', null, 'Đăng xuất khỏi trang quản trị');
        Session::destroy();
        View::redirect('/quan-tri/dang-nhap');
    }

    public function passwordForm(): void
    {
        View::render('admin/password', ['title' => 'Đổi mật khẩu', 'errors' => []], 'admin');
    }

    public function changePassword(): void
    {
        $user = Auth::user();
        $input = new Input($_POST);
        $new = $input->password('new_password');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
            $input->errors['current_password'] = 'Mật khẩu hiện tại chưa đúng.';
        }
        if ($new !== ($_POST['confirm_password'] ?? '')) {
            $input->errors['confirm_password'] = 'Hai lần nhập mật khẩu mới chưa giống nhau.';
        }
        if (!$input->ok()) {
            View::render('admin/password', ['title' => 'Đổi mật khẩu', 'errors' => $input->errors], 'admin', 422);
            return;
        }
        UserRepository::setPassword((int) $user['id'], $new);
        Auth::login(UserRepository::find((int) $user['id']));
        ActivityRepository::record('password', 'user', (int) $user['id'], 'Đổi mật khẩu của chính mình');
        Session::flash('ok', 'Đã đổi mật khẩu. Các phiên đăng nhập khác đã bị đăng xuất.');
        View::redirect('/quan-tri/mat-khau');
    }

    private function show(string $username, ?string $error, int $status = 200): void
    {
        View::render('admin/login', ['title' => 'Đăng nhập quản trị Volta', 'username' => $username, 'error' => $error], 'bare', $status);
    }
}
