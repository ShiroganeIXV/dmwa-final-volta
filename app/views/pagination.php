<?php if ($result['pages'] > 1):
    $current = $result['page'];
    $last = $result['pages'];
    $numbers = array_values(array_unique(array_filter([1, $current - 1, $current, $current + 1, $last], static fn ($n) => $n >= 1 && $n <= $last)));
    sort($numbers);
    $previous = 0; ?>
<nav class="pages" aria-label="Phân trang">
  <?php if ($current > 1): ?><a href="<?= e(query_with($query, ['trang' => $current - 1])) ?>" rel="prev">Trước</a><?php endif ?>
  <?php foreach ($numbers as $n): ?>
    <?php if ($n > $previous + 1): ?><span>…</span><?php endif ?>
    <?php if ($n === $current): ?><b aria-current="page"><?= $n ?></b><?php else: ?><a href="<?= e(query_with($query, ['trang' => $n])) ?>"><?= $n ?></a><?php endif ?>
    <?php $previous = $n; endforeach ?>
  <?php if ($current < $last): ?><a href="<?= e(query_with($query, ['trang' => $current + 1])) ?>" rel="next">Sau</a><?php endif ?>
</nav>
<?php endif ?>
