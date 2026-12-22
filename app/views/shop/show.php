<div class="wrap">
  <nav class="crumb" aria-label="Vị trí trang"><a href="/">Trang chủ</a> / <a href="/san-pham?danh-muc=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a> / <?= e($product['name']) ?></nav>
  <article class="detail">
    <div>
      <?php $main = $product['images'][0] ?? null; ?>
      <div class="detail-img"><img src="<?= e(image_url($main['file_name'] ?? null)) ?>" alt="<?= e($product['name']) ?>"></div>
      <?php if (count($product['images']) > 1): ?>
      <ul class="thumbs"><?php foreach (array_slice($product['images'], 1) as $image): ?><li><a href="<?= e(image_url($image['file_name'])) ?>"><img src="<?= e(image_url($image['file_name'], true)) ?>" alt="Ảnh khác của <?= e($product['name']) ?>"></a></li><?php endforeach ?></ul>
      <?php endif ?>
      <?php if (!empty($main['credit'])): ?><p class="credit">Ảnh: <?= e($main['credit']) ?><?php if (str_starts_with($main['source_url'], 'https://')): ?>, <a href="<?= e($main['source_url']) ?>" rel="noopener">nguồn</a><?php endif ?></p><?php endif ?>
    </div>
    <div>
      <h1><?= e($product['name']) ?></h1>
      <p class="price"><?= money($product['price']) ?></p>
      <p class="stock <?= (int) $product['stock'] > 0 ? '' : 'stock-off' ?>"><?= (int) $product['stock'] > 0 ? 'Còn ' . number($product['stock']) . ' sản phẩm trong kho' : 'Tạm hết hàng' ?></p>
      <p class="desc"><?= nl2br(e($product['description'])) ?></p>
      <dl class="spec">
        <div><dt>Mã sản phẩm</dt><dd><?= e($product['sku']) ?></dd></div>
        <div><dt>Danh mục</dt><dd><?= e($product['category_name']) ?></dd></div>
        <div><dt>Ngày tạo</dt><dd><?= datetime($product['created_at']) ?></dd></div>
        <div><dt>Cập nhật</dt><dd><?= datetime($product['updated_at']) ?></dd></div>
      </dl>
    </div>
  </article>
  <?php if ($product['related']): ?>
  <section class="block"><h2>Cùng danh mục</h2>
  <ul class="grid grid-4"><?php foreach ($product['related'] as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul></section>
  <?php endif ?>
</div>
