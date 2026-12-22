<?php
$menu = Volta\Repositories\CategoryRepository::publicList();
$current = $query['danh-muc'] ?? ($product['category_slug'] ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="Volta bán điện thoại, laptop, máy ảnh, thiết bị âm thanh và nhà thông minh với giá niêm yết.">
<link rel="icon" href="/assets/img/volta.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/volta.css') ?>">
<script src="<?= asset('js/cua-hang.js') ?>" defer></script>
</head>
<body>
<a class="skip" href="#noi-dung">Tới nội dung chính</a>
<header class="top">
  <div class="wrap top-row">
    <a class="logo" href="/"><img src="/assets/img/volta.svg" alt="" width="36" height="36">Volta</a>
    <form class="search" action="/san-pham" role="search">
      <label class="sr" for="tim">Tìm sản phẩm</label>
      <?= icon('search') ?>
      <input id="tim" type="search" name="q" maxlength="100" placeholder="Bạn đang tìm thiết bị nào?" value="<?= e($query['q'] ?? '') ?>">
      <button>Tìm</button>
    </form>
    <a class="top-link" href="/san-pham">Tất cả sản phẩm</a>
  </div>
  <nav class="menu" aria-label="Danh mục sản phẩm">
    <ul class="wrap"><?php foreach ($menu as $item): ?>
      <li><a href="/san-pham?danh-muc=<?= e($item['slug']) ?>" <?= $item['slug'] === $current ? 'aria-current="true"' : '' ?>><?= icon(category_icon($item['slug']), 18) ?><?= e($item['name']) ?></a></li>
    <?php endforeach ?></ul>
  </nav>
</header>
<main id="noi-dung"><?= $content ?></main>
<footer class="foot">
  <div class="wrap foot-row">
    <div>
      <a class="logo" href="/"><img src="/assets/img/volta.svg" alt="" width="32" height="32">Volta</a>
      <p>Trang giới thiệu thiết bị điện tử kèm giá niêm yết và số lượng còn trong kho.</p>
    </div>
    <nav aria-label="Danh mục ở chân trang"><h2>Danh mục</h2><ul><?php foreach ($menu as $item): ?><li><a href="/san-pham?danh-muc=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a></li><?php endforeach ?></ul></nav>
    <div>
      <h2>Nguồn dữ liệu</h2>
      <p>Đây là bài tập môn học, không bán hàng thật. Ảnh, thông số và giá tham khảo lấy từ CellphoneS, đường dẫn gốc ghi ở từng sản phẩm.</p>
    </div>
  </div>
</footer>
</body>
</html>
