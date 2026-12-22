<div class="head"><h1>Tài khoản</h1><a class="btn" href="/quan-tri/tai-khoan/them"><?= icon('plus', 18) ?>Thêm tài khoản</a></div>
<div class="scroll"><table>
  <thead><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Tình trạng</th><th>Đăng nhập gần nhất</th><th>Thao tác</th></tr></thead>
  <tbody><?php foreach ($users as $row): ?><tr>
    <td><a href="/quan-tri/tai-khoan/<?= (int) $row['id'] ?>"><?= e($row['username']) ?></a></td><td class="nowrap"><?= e($row['full_name']) ?></td><td><?= e($row['email']) ?></td>
    <td class="nowrap"><?= $row['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></td>
    <td class="nowrap"><span class="tag <?= $row['is_active'] ? 'tag-on' : 'tag-off' ?>"><?= $row['is_active'] ? 'Đang hoạt động' : 'Đã khóa' ?></span></td>
    <td class="nowrap"><?= datetime($row['last_login_at']) ?></td>
    <td><form method="post" action="/quan-tri/tai-khoan/<?= (int) $row['id'] ?>/xoa" data-confirm="Xóa tài khoản <?= e($row['username']) ?>?"><?= csrf_field() ?><button class="linkish danger">Xóa</button></form></td>
  </tr><?php endforeach ?></tbody>
</table></div>
