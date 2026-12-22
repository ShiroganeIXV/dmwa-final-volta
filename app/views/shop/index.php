<div class="wrap listing">
  <aside>
    <form class="filter" id="loc" action="/san-pham">
      <h2>Lọc sản phẩm</h2>
      <?php if ($query['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($query['q']) ?>"><?php endif ?>
      <div><label for="danh-muc">Danh mục</label>
      <select id="danh-muc" name="danh-muc">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($categories as $item): ?>
        <option value="<?= e($item['slug']) ?>" <?= $item['slug'] === $query['danh-muc'] ? 'selected' : '' ?>><?= e($item['name']) ?> (<?= (int) $item['product_count'] ?>)</option>
        <?php endforeach ?>
      </select></div>
      <div class="pair">
        <div><label for="gia-tu">Giá từ (đ)</label><input id="gia-tu" name="gia-tu" inputmode="numeric" placeholder="0" value="<?= $query['gia-tu'] === '' ? '' : e(number($query['gia-tu'])) ?>"></div>
        <div><label for="gia-den">Giá đến (đ)</label><input id="gia-den" name="gia-den" inputmode="numeric" placeholder="50.000.000" value="<?= $query['gia-den'] === '' ? '' : e(number($query['gia-den'])) ?>"></div>
      </div>
      <?php if ($priceError): ?><p class="err"><?= e($priceError) ?></p><?php endif ?>
      <button class="btn">Áp dụng</button>
      <a class="clear" href="/san-pham">Xóa bộ lọc</a>
    </form>
  </aside>
  <section>
    <div class="list-head">
      <div>
        <h1><?= e($query['q'] !== '' ? 'Kết quả cho “' . $query['q'] . '”' : ($category['name'] ?? 'Tất cả sản phẩm')) ?></h1>
        <p class="muted"><?= number($result['total']) ?> sản phẩm<?php if ($category && $category['description']): ?>. <?= e($category['description']) ?><?php endif ?></p>
      </div>
      <div class="sort">
        <label for="sap-xep">Sắp xếp</label>
        <select id="sap-xep" name="sap-xep" form="loc">
          <?php foreach (['moi-cap-nhat' => 'Mới cập nhật trước', 'cu-nhat' => 'Cũ nhất trước', 'gia-tang' => 'Giá thấp đến cao', 'gia-giam' => 'Giá cao đến thấp'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= $key === $query['sap-xep'] ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach ?>
        </select>
      </div>
    </div>
    <?php if ($result['items']): ?>
    <ul class="grid grid-4"><?php foreach ($result['items'] as $item) { echo Volta\Core\View::capture('shop/card', ['item' => $item]); } ?></ul>
    <?= Volta\Core\View::capture('pagination', ['result' => $result, 'query' => $query]) ?>
    <?php else: ?>
    <div class="empty"><?= icon('search-x', 32) ?><p><b>Chưa có sản phẩm phù hợp.</b></p><p>Thử từ khóa ngắn hơn hoặc nới rộng khoảng giá.</p><a class="btn" href="/san-pham">Xem tất cả sản phẩm</a></div>
    <?php endif ?>
  </section>
</div>
