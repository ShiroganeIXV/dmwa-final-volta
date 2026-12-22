<?php
$brief = [];
foreach (array_slice(spec_rows($item['specs'] ?? ''), 0, 4) as [$label, $value]) {
    $text = preg_match('/^[\d.,]+$/', $value) ? "$label $value" : $value;
    if (mb_strlen($text) <= 22 && count($brief) < 3) {
        $brief[] = $text;
    }
}
$left = (int) $item['stock'];
?>
<li class="card">
  <a href="/san-pham/<?= e($item['slug']) ?>">
    <span class="card-img"><img src="<?= e(image_url($item['image'], true)) ?>" alt="" width="400" height="400" loading="lazy"></span>
    <span class="card-name"><?= e($item['name']) ?></span>
    <?php if ($brief): ?><span class="card-brief"><?php foreach ($brief as $text): ?><span><?= e($text) ?></span><?php endforeach ?></span><?php endif ?>
    <span class="card-price"><?= money($item['price']) ?></span>
    <span class="card-meta <?= $left === 0 ? 'is-out' : ($left <= (int) $item['low_stock_threshold'] ? 'is-low' : '') ?>"><?= $left === 0 ? 'Tạm hết hàng' : ($left <= (int) $item['low_stock_threshold'] ? 'Chỉ còn ' . $left : 'Còn hàng') ?></span>
  </a>
</li>
