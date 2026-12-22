<?php $field = static fn (array $data): string => Volta\Core\View::capture('admin/field', $data + ['errors' => $errors]); ?>
<div class="head"><h1><?= $category['id'] ? 'Sửa danh mục' : 'Thêm danh mục' ?></h1><a class="back" href="/quan-tri/danh-muc"><?= icon('arrow-left', 18) ?>Về danh sách</a></div>
<form class="panel narrow" method="post" action="/quan-tri/danh-muc/<?= (int) $category['id'] ?: 'them' ?>">
  <?= csrf_field() ?>
  <?= $field(['name' => 'name', 'label' => 'Tên danh mục', 'value' => $category['name'], 'attributes' => 'maxlength="100" required']) ?>
  <?= $field(['name' => 'description', 'label' => 'Mô tả', 'type' => 'textarea', 'value' => $category['description'], 'attributes' => 'maxlength="500"']) ?>
  <button class="btn"><?= $category['id'] ? 'Lưu danh mục' : 'Thêm danh mục' ?></button>
</form>
