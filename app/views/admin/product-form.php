<?php
$field = static fn (array $data): string => Volta\Core\View::capture('admin/field', $data + ['errors' => $errors]);
$options = ['' => 'Chọn danh mục'] + array_column($categories, 'name', 'id');
$id = (int) $product['id'];
?>
<div class="head"><h1><?= $id ? e($product['name']) : 'Thêm sản phẩm' ?></h1><a class="back" href="/quan-tri/san-pham"><?= icon('arrow-left', 18) ?>Về danh sách</a></div>
<div class="two">
<form class="panel" method="post" enctype="multipart/form-data" action="/quan-tri/san-pham/<?= $id ?: 'them' ?>">
  <?= csrf_field() ?>
  <div class="pair">
    <?= $field(['name' => 'sku', 'label' => 'Mã sản phẩm', 'value' => $product['sku'], 'attributes' => 'maxlength="40" required']) ?>
    <?= $field(['name' => 'category_id', 'label' => 'Danh mục', 'type' => 'select', 'options' => $options, 'value' => $product['category_id'] ?: '']) ?>
  </div>
  <?= $field(['name' => 'name', 'label' => 'Tên sản phẩm', 'value' => $product['name'], 'attributes' => 'maxlength="180" required']) ?>
  <?= $field(['name' => 'description', 'label' => 'Mô tả', 'type' => 'textarea', 'value' => $product['description'], 'attributes' => 'maxlength="5000" required']) ?>
  <?= $field(['name' => 'specs', 'label' => 'Thông số kỹ thuật', 'type' => 'textarea', 'value' => $product['specs'], 'hint' => 'Mỗi dòng một thông số theo dạng “Tên: giá trị”. Các dòng đầu, nếu ngắn, hiện ở thẻ sản phẩm.', 'attributes' => 'maxlength="5000"']) ?>
  <div class="pair">
    <?= $field(['name' => 'price', 'label' => 'Giá bán (đ)', 'type' => 'number', 'value' => $product['price'], 'attributes' => 'min="1000" step="1" required']) ?>
    <?= $field(['name' => 'stock', 'label' => 'Tồn kho', 'type' => 'number', 'value' => $product['stock'], 'attributes' => 'min="0" step="1" required']) ?>
  </div>
  <div class="pair">
  <?= $field(['name' => 'low_stock_threshold', 'label' => 'Báo sắp hết khi còn', 'type' => 'number', 'value' => $product['low_stock_threshold'], 'attributes' => 'min="0" step="1" required']) ?>
  <?= $field(['name' => 'status', 'label' => 'Trạng thái', 'type' => 'select', 'options' => ['active' => 'Đang bán', 'hidden' => 'Đang ẩn'], 'value' => $product['status']]) ?>
  </div>
  <label class="check"><input type="checkbox" name="is_featured" value="1" <?= (int) $product['is_featured'] ? 'checked' : '' ?>>Bày ở kệ hàng đầu trang chủ</label>
  <div class="field">
    <label for="images">Thêm ảnh</label>
    <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
    <?php if (isset($errors['images'])): ?><p class="err"><?= e($errors['images']) ?></p><?php else: ?><p class="hint">JPG, PNG hoặc WebP, mỗi ảnh tối đa 3 MB, tối đa 5 ảnh mỗi lần.</p><?php endif ?>
  </div>
  <button class="btn"><?= $id ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
</form>
<?php if ($id): ?>
<section class="panel">
  <h2>Ảnh sản phẩm</h2>
  <?php if (!$images): ?><p class="muted">Sản phẩm chưa có ảnh. Chọn ảnh ở ô “Thêm ảnh” rồi lưu.</p><?php endif ?>
  <ul class="gallery"><?php foreach ($images as $image): ?>
    <li><img src="<?= e(image_url($image['file_name'], true)) ?>" alt="Ảnh sản phẩm">
      <div><?php if ((int) $image['is_primary']): ?><b>Ảnh chính</b><?php else: ?>
        <form method="post" action="/quan-tri/san-pham/<?= $id ?>/anh/<?= (int) $image['id'] ?>/chinh"><?= csrf_field() ?><button class="linkish">Đặt làm ảnh chính</button></form><?php endif ?>
        <form method="post" action="/quan-tri/san-pham/<?= $id ?>/anh/<?= (int) $image['id'] ?>/xoa" data-confirm="Xóa ảnh này?"><?= csrf_field() ?><button class="linkish danger">Xóa ảnh</button></form>
      </div></li>
  <?php endforeach ?></ul>
</section>
<?php endif ?>
</div>
