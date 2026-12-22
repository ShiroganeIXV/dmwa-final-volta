<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="Volta bán điện thoại, laptop, máy ảnh, thiết bị âm thanh và nhà thông minh với giá niêm yết.">
<link rel="icon" href="/assets/img/volta.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/volta.css') ?>">
</head>
<body>
<a class="skip" href="#noi-dung">Tới nội dung chính</a>
<header class="top">
  <div class="wrap top-row">
    <a class="logo" href="/"><img src="/assets/img/volta.svg" alt="" width="34" height="34">Volta</a>
    <form class="search" action="/san-pham" role="search">
      <label class="sr" for="tim">Tìm sản phẩm</label>
      <input id="tim" type="search" name="q" maxlength="100" placeholder="Tìm theo tên sản phẩm" value="<?= e($query['q'] ?? '') ?>">
      <button>Tìm</button>
    </form>
    <a class="top-link" href="/san-pham">Tất cả sản phẩm</a>
  </div>
</header>
<main id="noi-dung"><?= $content ?></main>
<footer class="foot">
  <div class="wrap">
    <p><strong>Volta</strong> giới thiệu thiết bị điện tử kèm giá niêm yết và số lượng tồn kho.</p>
    <p>Ảnh sản phẩm lấy từ Wikimedia Commons, tác giả và giấy phép ghi ở từng trang sản phẩm.</p>
  </div>
</footer>
</body>
</html>
