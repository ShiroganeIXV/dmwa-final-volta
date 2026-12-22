<?php $field = static fn (array $data): string => Volta\Core\View::capture('admin/field', $data + ['errors' => $errors]); $isNew = !$account['id']; ?>
<div class="head"><h1><?= $isNew ? 'Thêm tài khoản' : 'Sửa tài khoản ' . e($account['username']) ?></h1><a class="back" href="/quan-tri/tai-khoan"><?= icon('arrow-left', 18) ?>Về danh sách</a></div>
<form class="panel narrow" method="post" action="/quan-tri/tai-khoan/<?= (int) $account['id'] ?: 'them' ?>">
  <?= csrf_field() ?>
  <?php if ($isNew) { echo $field(['name' => 'username', 'label' => 'Tên đăng nhập', 'value' => $account['username'], 'attributes' => 'maxlength="40" autocomplete="off" required']); } ?>
  <?= $field(['name' => 'full_name', 'label' => 'Họ tên', 'value' => $account['full_name'], 'attributes' => 'maxlength="120" required']) ?>
  <?= $field(['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $account['email'], 'attributes' => 'maxlength="160" required']) ?>
  <?= $field(['name' => 'role', 'label' => 'Vai trò', 'type' => 'select', 'options' => ['staff' => 'Nhân viên', 'admin' => 'Quản trị viên'], 'value' => $account['role']]) ?>
  <?= $field(['name' => 'is_active', 'label' => 'Tình trạng', 'type' => 'select', 'options' => ['1' => 'Đang hoạt động', '0' => 'Khóa đăng nhập'], 'value' => $account['is_active']]) ?>
  <?= $field(['name' => 'password', 'label' => $isNew ? 'Mật khẩu' : 'Đặt mật khẩu mới', 'type' => 'password', 'value' => '', 'hint' => $isNew ? 'Từ 10 ký tự, có cả chữ và số.' : 'Để trống nếu giữ mật khẩu cũ.', 'attributes' => 'autocomplete="new-password"']) ?>
  <button class="btn"><?= $isNew ? 'Thêm tài khoản' : 'Lưu tài khoản' ?></button>
</form>
