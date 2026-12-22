<section class="hero">
  <div class="wrap hero-row">
    <div>
      <h1><?= number($latest['total']) ?> thiết bị điện&nbsp;tử, giá rõ ràng</h1>
      <p>Xem thông tin, giá bán và tồn kho của từng sản phẩm trước khi tới cửa hàng.</p>
      <a class="btn" href="/san-pham">Xem tất cả sản phẩm</a>
    </div>
    <?php if ($latest['items']): $first = $latest['items'][0]; ?>
    <a class="hero-item" href="/san-pham/<?= e($first['slug']) ?>">
      <img src="<?= e(image_url($first['image'])) ?>" alt="<?= e($first['name']) ?>" width="560" height="420">
      <span class="hero-tag"><b><?= e($first['name']) ?></b><span class="nowrap"><?= money($first['price']) ?></span></span>
    </a>
    <?php endif ?>
  </div>
</section>
<section class="wrap block">
  <h2>Danh mục</h2>
  <ul class="cats">
    <?php foreach ($categories as $item): ?>
    <li><a href="/san-pham?danh-muc=<?= e($item['slug']) ?>">
      <img src="<?= e(image_url($item['image'], true)) ?>" alt="" width="96" height="96" loading="lazy">
      <span><b><?= e($item['name']) ?></b><?= number($item['product_count']) ?> sản phẩm</span>
    </a></li>
    <?php endforeach ?>
  </ul>
</section>
<section class="wrap block">
  <h2>Mới cập nhật</h2>
  <ul class="grid grid-4"><?php foreach ($latest['items'] as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul>
</section>
