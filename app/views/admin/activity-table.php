<?php use Volta\Repositories\ActivityRepository as Log; ?>
<div class="scroll"><table>
  <thead><tr><th>Thời gian</th><th>Tài khoản</th><th>Hành động</th><th>Đối tượng</th><th>Chi tiết</th><th>Địa chỉ IP</th></tr></thead>
  <tbody><?php foreach ($items as $row): ?><tr>
    <td class="nowrap"><?= datetime($row['created_at']) ?></td><td><?= e($row['username']) ?></td>
    <td class="nowrap"><?= e(Log::ACTIONS[$row['action']] ?? $row['action']) ?></td><td class="nowrap"><?= e(Log::ENTITIES[$row['entity']] ?? $row['entity']) ?></td>
    <td class="wide"><?= e($row['detail']) ?></td><td><?= e($row['ip']) ?></td>
  </tr><?php endforeach ?></tbody>
</table></div>
