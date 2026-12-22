<?php
use Volta\Core\{Auth, Session};
$me = Auth::user();
$flash = Session::takeFlash();
$here = strtok($_SERVER['REQUEST_URI'], '?');
$links = Auth::isAdmin()
    ? ['/quan-tri' => ['Tổng quan', 'layout-dashboard'], '/quan-tri/san-pham' => ['Sản phẩm', 'package'], '/quan-tri/danh-muc' => ['Danh mục', 'tags'], '/quan-tri/tai-khoan' => ['Tài khoản', 'users'], '/quan-tri/nhat-ky' => ['Nhật ký thao tác', 'history']]
    : ['/quan-tri/san-pham' => ['Sản phẩm', 'package'], '/quan-tri/danh-muc' => ['Danh mục', 'tags']];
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
    <?php foreach ($links as $href => [$label, $glyph]): $active = $href === '/quan-tri' ? $here === $href : str_starts_with($here, $href); ?>
    <a href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= icon($glyph) ?><?= $label ?></a>
    <?php endforeach ?>
  </nav>
  <div class="me">
    <p><b><?= e($me['full_name']) ?></b><span><?= $me['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></span></p>
    <a href="/quan-tri/mat-khau"><?= icon('key-round', 18) ?>Đổi mật khẩu</a>
    <a href="/"><?= icon('store', 18) ?>Xem cửa hàng</a>
    <form method="post" action="/quan-tri/dang-xuat"><?= csrf_field() ?><button class="linkish"><?= icon('log-out', 18) ?>Đăng xuất</button></form>
  </div>
</header>
<main id="noi-dung">
  <?php if ($flash): ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p><?php endif ?>
  <?= $content ?>
</main>
</body>
</html>
