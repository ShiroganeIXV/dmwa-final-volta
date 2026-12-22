<?php use Volta\Repositories\ActivityRepository as Log; ?>
<h1>Nhật ký thao tác</h1>
<form class="toolbar" action="/quan-tri/nhat-ky">
  <input type="search" name="q" aria-label="Tìm trong nhật ký" placeholder="Tài khoản hoặc nội dung" value="<?= e($query['q']) ?>">
  <select name="hanh-dong" aria-label="Hành động"><option value="">Mọi hành động</option><?php foreach (Log::ACTIONS as $key => $label): ?><option value="<?= $key ?>" <?= $key === $query['hanh-dong'] ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
  <select name="doi-tuong" aria-label="Đối tượng"><option value="">Mọi đối tượng</option><?php foreach (Log::ENTITIES as $key => $label): ?><option value="<?= $key ?>" <?= $key === $query['doi-tuong'] ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
  <button class="btn">Lọc</button>
</form>
<p class="muted"><?= number($result['total']) ?> thao tác</p>
<?= Volta\Core\View::capture('admin/activity-table', ['items' => $result['items']]) ?>
<?= Volta\Core\View::capture('pagination', ['result' => $result, 'query' => $query]) ?>
