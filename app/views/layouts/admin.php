<?php
use Volta\Core\{Auth, Session};
$me = Auth::user();
$flash = Session::takeFlash();
$here = strtok($_SERVER['REQUEST_URI'], '?');
$links = Auth::isAdmin()
    ? ['/quan-tri' => 'Tổng quan', '/quan-tri/san-pham' => 'Sản phẩm', '/quan-tri/danh-muc' => 'Danh mục', '/quan-tri/tai-khoan' => 'Tài khoản', '/quan-tri/nhat-ky' => 'Nhật ký thao tác']
    : ['/quan-tri/san-pham' => 'Sản phẩm', '/quan-tri/danh-muc' => 'Danh mục'];
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Quản trị Volta</title>
<link rel="icon" href="/assets/img/volta.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/volta.css') ?>">
<script src="<?= asset('js/quan-tri.js') ?>" defer></script>
</head>
<body class="admin">
<a class="skip" href="#noi-dung">Tới nội dung chính</a>
<header class="side">
  <a class="logo" href="/quan-tri"><img src="/assets/img/volta.svg" alt="" width="30" height="30">Volta</a>
  <nav aria-label="Quản trị">
    <?php foreach ($links as $href => $label): $active = $href === '/quan-tri' ? $here === $href : str_starts_with($here, $href); ?>
    <a href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
  </nav>
  <div class="me">
    <b><?= e($me['full_name']) ?></b>
    <span><?= $me['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></span>
    <a href="/quan-tri/mat-khau">Đổi mật khẩu</a>
    <a href="/">Xem cửa hàng</a>
    <form method="post" action="/quan-tri/dang-xuat"><?= csrf_field() ?><button class="linkish">Đăng xuất</button></form>
  </div>
</header>
<main id="noi-dung">
  <?php if ($flash): ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php endif ?>
  <?= $content ?>
</main>
</body>
</html>
