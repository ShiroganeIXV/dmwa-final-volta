<h1>Tổng quan</h1>
<dl class="figures">
  <div><dt><?= icon('package') ?>Sản phẩm</dt><dd><?= number($products['total']) ?></dd><dd class="sub"><?= number($products['active']) ?> đang bán, <?= number($products['hidden']) ?> đang ẩn</dd></div>
  <div><dt><?= icon('tags') ?>Danh mục</dt><dd><?= count($categories) ?></dd><dd class="sub">đang dùng để phân loại</dd></div>
  <div><dt><?= icon('users') ?>Tài khoản</dt><dd><?= number($users['total']) ?></dd><dd class="sub"><?= $users['admins'] ?> quản trị, <?= $users['staff'] ?> nhân viên, <?= $users['locked'] ?> bị khóa</dd></div>
  <div><dt><?= icon('wallet') ?>Giá trị tồn kho</dt><dd><?= number(round($products['inventory_value'] / 1_000_000)) ?> tr</dd><dd class="sub"><?= number($products['units']) ?> sản phẩm trong kho</dd></div>
  <div><dt><?= icon('triangle-alert') ?>Sắp hết hàng</dt><dd><?= number($products['low_stock']) ?></dd><dd class="sub">trong đó <?= number($products['sold_out']) ?> đã hết</dd></div>
</dl>
<div class="two">
  <section class="panel">
    <h2>Sản phẩm theo danh mục</h2>
    <?php $largest = max(1, ...array_map(static fn ($c) => (int) $c['product_count'], $categories ?: [['product_count' => 1]])); ?>
    <ul class="bars"><?php foreach ($categories as $row): ?>
      <li><span><?= e($row['name']) ?></span><progress max="<?= $largest ?>" value="<?= (int) $row['product_count'] ?>"><?= (int) $row['product_count'] ?></progress><b><?= number($row['product_count']) ?></b></li>
    <?php endforeach ?></ul>
  </section>
  <section class="panel">
    <h2>Thông tin hệ thống</h2>
    <dl class="spec">
      <div><dt>Phiên bản</dt><dd><?= e($system['version']) ?> (<?= e($system['environment']) ?>)</dd></div>
      <div><dt>PHP / MySQL</dt><dd><?= e($system['php']) ?> / <?= e($system['mysql']) ?></dd></div>
      <div><dt>Cơ sở dữ liệu</dt><dd><?= $system['database_mb'] ?> MB, <?= $system['connections'] ?> kết nối, chạy <?= $system['mysql_uptime_hours'] ?> giờ</dd></div>
      <?php if ($monitor = $system['monitor']): ?>
      <div><dt>CPU máy chủ</dt><dd><meter min="0" max="100" high="85" value="<?= (float) $monitor['cpu'] ?>"></meter> <?= (float) $monitor['cpu'] ?>%</dd></div>
      <div><dt>RAM máy chủ</dt><dd><meter min="0" max="100" high="85" value="<?= (float) $monitor['ram'] ?>"></meter> <?= (float) $monitor['ram'] ?>%</dd></div>
      <div><dt>Ổ đĩa</dt><dd><meter min="0" max="100" high="85" value="<?= (float) $monitor['disk'] ?>"></meter> <?= (float) $monitor['disk'] ?>%</dd></div>
      <div><dt>Dịch vụ</dt><dd>web <?= e($monitor['web']) ?>, app <?= e($monitor['app']) ?>, db <?= e($monitor['db']) ?></dd></div>
      <div><dt>Lần đo gần nhất</dt><dd><?= e(date('d/m/Y H:i', (int) $monitor['epoch'])) ?></dd></div>
      <?php else: ?><div><dt>Giám sát</dt><dd>Chưa có số đo trong 5 phút qua. Kiểm tra bộ hẹn giờ volta-giam-sat.</dd></div><?php endif ?>
      <div><dt>Sao lưu gần nhất</dt><dd><?= $system['backup'] ? e(date('d/m/Y H:i', (int) $system['backup']['epoch']) . ', ' . $system['backup']['size']) : 'Chưa có bản sao lưu' ?></dd></div>
    </dl>
  </section>
</div>
<section class="panel">
  <h2>Sản phẩm sắp hết hàng</h2>
  <?php if ($lowStock): ?>
  <div class="scroll"><table>
    <thead><tr><th>Mã</th><th>Tên sản phẩm</th><th>Danh mục</th><th class="num">Tồn kho</th><th class="num">Mức báo</th></tr></thead>
    <tbody><?php foreach ($lowStock as $row): ?><tr>
      <td class="nowrap"><?= e($row['sku']) ?></td><td class="wide"><a href="/quan-tri/san-pham/<?= (int) $row['id'] ?>"><?= e($row['name']) ?></a></td><td><?= e($row['category_name']) ?></td>
      <td class="num"><span class="tag <?= (int) $row['stock'] === 0 ? 'tag-off' : 'tag-low' ?>"><?= (int) $row['stock'] === 0 ? 'Hết hàng' : number($row['stock']) ?></span></td><td class="num"><?= number($row['low_stock_threshold']) ?></td>
    </tr><?php endforeach ?></tbody>
  </table></div>
  <p><a href="/quan-tri/san-pham?ton-kho=sap-het">Xem tất cả <?= number($products['low_stock']) ?> sản phẩm sắp hết</a></p>
  <?php else: ?><p class="muted">Mọi sản phẩm đều trên mức báo.</p><?php endif ?>
</section>
<section class="panel"><h2>Thao tác gần đây</h2><?= Volta\Core\View::capture('admin/activity-table', ['items' => $activities]) ?><p><a href="/quan-tri/nhat-ky">Xem toàn bộ nhật ký</a></p></section>
