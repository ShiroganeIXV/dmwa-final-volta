<li class="card">
  <a href="/san-pham/<?= e($item['slug']) ?>">
    <span class="card-img"><img src="<?= e(image_url($item['image'], true)) ?>" alt="" width="400" height="300" loading="lazy"></span>
    <span class="card-name"><?= e($item['name']) ?></span>
    <span class="card-price"><?= money($item['price']) ?></span>
    <span class="card-meta"><?= e($item['category_name']) ?></span>
    <?php if ((int) $item['stock'] === 0): ?><span class="tag tag-off">Hết hàng</span><?php endif ?>
  </a>
</li>
