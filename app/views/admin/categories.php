<div class="head"><h1>Danh mục</h1><a class="btn" href="/quan-tri/danh-muc/them"><?= icon('plus', 18) ?>Thêm danh mục</a></div>
<div class="scroll"><table>
  <thead><tr><th>Tên danh mục</th><th>Mô tả</th><th class="num">Sản phẩm</th><th class="num">Tồn kho</th><th>Cập nhật</th><th>Thao tác</th></tr></thead>
  <tbody><?php foreach ($categories as $row): ?><tr>
    <td class="nowrap"><a href="/quan-tri/danh-muc/<?= (int) $row['id'] ?>"><?= e($row['name']) ?></a></td><td class="wide"><?= e($row['description']) ?></td>
    <td class="num"><?= number($row['product_count']) ?></td><td class="num"><?= number($row['units']) ?></td><td class="nowrap"><?= datetime($row['updated_at']) ?></td>
    <td><form method="post" action="/quan-tri/danh-muc/<?= (int) $row['id'] ?>/xoa" data-confirm="Xóa danh mục <?= e($row['name']) ?>?"><?= csrf_field() ?><button class="linkish danger">Xóa</button></form></td>
  </tr><?php endforeach ?></tbody>
</table></div>
