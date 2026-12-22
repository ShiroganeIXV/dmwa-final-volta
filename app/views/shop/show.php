<?php
$main = $product['images'][0] ?? null;
$specs = spec_rows($product['specs']);
$left = (int) $product['stock'];
?>
<div class="wrap">
  <nav class="crumb" aria-label="Vị trí trang"><a href="/">Trang chủ</a><?= icon('chevron-right', 16) ?><a href="/san-pham?danh-muc=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a><?= icon('chevron-right', 16) ?><span><?= e($product['name']) ?></span></nav>
  <article class="detail">
    <div class="detail-media">
      <div class="detail-img"><img src="<?= e(image_url($main['file_name'] ?? null)) ?>" alt="<?= e($product['name']) ?>" width="900" height="900"></div>
      <?php if (count($product['images']) > 1): ?>
      <ul class="thumbs"><?php foreach ($product['images'] as $n => $image): ?><li><a href="<?= e(image_url($image['file_name'])) ?>" <?= $n === 0 ? 'aria-current="true"' : '' ?>><img src="<?= e(image_url($image['file_name'], true)) ?>" alt="Ảnh <?= $n + 1 ?> của <?= e($product['name']) ?>" width="80" height="80"></a></li><?php endforeach ?></ul>
      <?php endif ?>
    </div>
    <div class="detail-info">
      <h1><?= e($product['name']) ?></h1>
      <p class="price"><?= money($product['price']) ?></p>
      <p class="stock <?= $left > 0 ? '' : 'stock-off' ?>"><?= $left > 0 ? 'Còn ' . number($left) . ' sản phẩm trong kho' : 'Tạm hết hàng' ?></p>
      <?php if ($specs): ?>
      <dl class="key"><?php foreach (array_slice($specs, 0, 4) as [$label, $value]): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach ?></dl>
      <?php endif ?>
      <p class="desc"><?= nl2br(e($product['description'])) ?></p>
      <dl class="spec">
        <div><dt>Mã sản phẩm</dt><dd><?= e($product['sku']) ?></dd></div>
        <div><dt>Danh mục</dt><dd><?= e($product['category_name']) ?></dd></div>
        <div><dt>Ngày tạo</dt><dd><?= datetime($product['created_at']) ?></dd></div>
        <div><dt>Cập nhật</dt><dd><?= datetime($product['updated_at']) ?></dd></div>
      </dl>
      <?php if (!empty($main['credit'])): ?><p class="credit">Ảnh: <?= e($main['credit']) ?><?php if (str_starts_with($main['source_url'], 'https://')): ?>, <a href="<?= e($main['source_url']) ?>" rel="noopener">xem trang gốc</a><?php endif ?></p><?php endif ?>
    </div>
  </article>
  <?php if (count($specs) > 4): ?>
  <section class="block full-spec"><h2>Thông số kỹ thuật</h2>
    <dl class="spec"><?php foreach ($specs as [$label, $value]): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach ?></dl>
  </section>
  <?php endif ?>
  <?php if ($product['related']): ?>
  <section class="block"><div class="row-head"><h2>Cùng danh mục</h2><a href="/san-pham?danh-muc=<?= e($product['category_slug']) ?>">Xem tất cả <?= e($product['category_name']) ?></a></div>
  <ul class="grid grid-5"><?php foreach ($product['related'] as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul></section>
  <?php endif ?>
</div>
