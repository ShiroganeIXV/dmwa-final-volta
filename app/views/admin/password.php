<?php $field = static fn (array $data): string => Volta\Core\View::capture('admin/field', $data + ['errors' => $errors, 'type' => 'password', 'value' => '']); ?>
<h1>Đổi mật khẩu</h1>
<form class="panel narrow" method="post" action="/quan-tri/mat-khau">
  <?= csrf_field() ?>
  <?= $field(['name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'attributes' => 'autocomplete="current-password" required']) ?>
  <?= $field(['name' => 'new_password', 'label' => 'Mật khẩu mới', 'hint' => 'Từ 10 ký tự, có cả chữ và số.', 'attributes' => 'autocomplete="new-password" required']) ?>
  <?= $field(['name' => 'confirm_password', 'label' => 'Nhập lại mật khẩu mới', 'attributes' => 'autocomplete="new-password" required']) ?>
  <button class="btn">Đổi mật khẩu</button>
</form>
