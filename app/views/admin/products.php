<div class="head"><h1>Sản phẩm</h1><a class="btn" href="/quan-tri/san-pham/them">Thêm sản phẩm</a></div>
<form class="toolbar" action="/quan-tri/san-pham">
  <input type="search" name="q" aria-label="Tìm sản phẩm" placeholder="Tên hoặc mã sản phẩm" value="<?= e($query['q']) ?>">
  <select name="danh-muc" aria-label="Danh mục"><option value="">Mọi danh mục</option><?php foreach ($categories as $row): ?><option value="<?= (int) $row['id'] ?>" <?= (string) $row['id'] === $query['danh-muc'] ? 'selected' : '' ?>><?= e($row['name']) ?></option><?php endforeach ?></select>
  <select name="trang-thai" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><option value="active" <?= $query['trang-thai'] === 'active' ? 'selected' : '' ?>>Đang bán</option><option value="hidden" <?= $query['trang-thai'] === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option></select>
  <button class="btn">Tìm</button>
</form>
<p class="muted"><?= number($result['total']) ?> sản phẩm</p>
<?php if ($result['items']): ?>
<div class="scroll"><table>
  <thead><tr><th>Ảnh</th><th>Mã</th><th>Tên sản phẩm</th><th>Danh mục</th><th class="num">Giá bán</th><th class="num">Tồn kho</th><th>Trạng thái</th><th>Cập nhật</th><th>Thao tác</th></tr></thead>
  <tbody><?php foreach ($result['items'] as $row): ?><tr>
    <td><img class="mini" src="<?= e(image_url($row['image'], true)) ?>" alt="" width="52" height="40" loading="lazy"></td>
    <td class="nowrap"><?= e($row['sku']) ?></td>
    <td class="wide"><a href="/quan-tri/san-pham/<?= (int) $row['id'] ?>"><?= e($row['name']) ?></a></td>
    <td><?= e($row['category_name']) ?></td>
    <td class="num nowrap"><?= money($row['price']) ?></td><td class="num"><?= number($row['stock']) ?></td>
    <td class="nowrap"><span class="tag <?= $row['status'] === 'active' ? 'tag-on' : 'tag-off' ?>"><?= $row['status'] === 'active' ? 'Đang bán' : 'Đang ẩn' ?></span></td>
    <td class="nowrap"><?= datetime($row['updated_at']) ?></td>
    <td><form method="post" action="/quan-tri/san-pham/<?= (int) $row['id'] ?>/xoa" data-confirm="Xóa <?= e($row['name']) ?>? Ảnh của sản phẩm cũng bị xóa."><?= csrf_field() ?><button class="linkish danger">Xóa</button></form></td>
  </tr><?php endforeach ?></tbody>
</table></div>
<?= Volta\Core\View::capture('pagination', ['result' => $result, 'query' => $query]) ?>
<?php else: ?><div class="empty"><p><b>Không có sản phẩm phù hợp.</b></p><p>Đổi từ khóa hoặc bộ lọc rồi tìm lại.</p></div><?php endif ?>
