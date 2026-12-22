<section class="hero">
  <div class="wrap">
    <div class="hero-text">
      <h1><?= number($latest['total']) ?> thiết bị điện&nbsp;tử đang có trên kệ</h1>
      <div>
        <p>Giá niêm yết, thông số và số còn trong kho hiện ngay ở từng sản phẩm.</p>
        <a class="btn" href="/san-pham">Xem tất cả sản phẩm</a>
      </div>
    </div>
    <?php if ($featured): ?>
    <ul class="shelf">
      <?php foreach ($featured as $item): ?>
      <li class="on-<?= e($item['category_slug']) ?>"><a href="/san-pham/<?= e($item['slug']) ?>">
        <span class="shelf-img"><img src="<?= e(image_url($item['image'])) ?>" alt="" width="600" height="600"></span>
        <span class="shelf-tag"><b><?= e($item['name']) ?></b><?= money($item['price']) ?></span>
      </a></li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </div>
</section>
<section class="wrap block">
  <h2>Danh mục</h2>
  <ul class="cats">
    <?php foreach ($categories as $item): ?>
    <li><a href="/san-pham?danh-muc=<?= e($item['slug']) ?>">
      <span class="cat-img"><img src="<?= e(image_url($item['image'], true)) ?>" alt="" width="160" height="160" loading="lazy"></span>
      <b><?= e($item['name']) ?></b><span><?= number($item['product_count']) ?> sản phẩm</span>
    </a></li>
    <?php endforeach ?>
  </ul>
</section>
<section class="wrap block">
  <div class="row-head"><h2>Mới cập nhật</h2><a href="/san-pham">Xem tất cả sản phẩm</a></div>
  <ul class="grid grid-4 latest"><?php foreach ($latest['items'] as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul>
</section>
<?php foreach ($shelves as ['category' => $category, 'items' => $items]): ?>
<section class="wrap block">
  <div class="row-head"><h2><?= e($category['name']) ?></h2><a href="/san-pham?danh-muc=<?= e($category['slug']) ?>">Xem <?= number($category['product_count']) ?> sản phẩm</a></div>
  <ul class="grid grid-5"><?php foreach ($items as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul>
</section>
<?php endforeach ?>
