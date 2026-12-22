const { test, expect } = require('@playwright/test');
const { PHIEN_ADMIN_12 } = require('./tien-ich');

test('V12-01 Kệ hàng trang chủ có sản phẩm, ảnh và giá', async ({ page }) => {
  await page.goto('/');
  const mon = page.locator('.shelf li');
  expect(await mon.count()).toBeGreaterThanOrEqual(3);
  for (const li of await mon.all()) {
    await expect(li).toContainText('đ');
    expect(await li.locator('img').evaluate(async (i) => { await i.decode(); return i.naturalWidth; })).toBeGreaterThan(100);
  }
  const vach = await page.locator('.shelf-img').evaluateAll((ds) => ds.map((d) => Math.round(d.getBoundingClientRect().bottom)));
  expect(new Set(vach).size).toBe(1);
});

test('V12-02 Bấm ảnh nhỏ đổi ảnh lớn ở trang chi tiết', async ({ page }) => {
  await page.goto('/san-pham/iphone-15-128gb');
  const lon = page.locator('.detail-img img');
  const dau = await lon.getAttribute('src');
  await page.locator('.thumbs a').nth(1).click();
  await expect(lon).not.toHaveAttribute('src', dau);
  await expect(page.locator('.thumbs a').nth(1)).toHaveAttribute('aria-current', 'true');
  await expect(page).toHaveURL(/iphone-15-128gb$/);
});

test('V12-03 Đổi cách sắp xếp áp dụng ngay', async ({ page }) => {
  await page.goto('/san-pham?danh-muc=laptop');
  await page.getByLabel('Sắp xếp').selectOption('gia-giam');
  await expect(page).toHaveURL(/danh-muc=laptop.*sap-xep=gia-giam/);
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('Laptop');
});

test.describe('quản trị', () => {
  test.use({ storageState: PHIEN_ADMIN_12 });
  test('V12-04 Nhập thông số và bày lên kệ', async ({ page }) => {
    page.on('dialog', (hop) => hop.accept());
    const ma = 'TS-' + Date.now();
    await page.goto('/quan-tri/san-pham/them');
    await page.getByLabel('Mã sản phẩm').fill(ma);
    await page.getByLabel('Danh mục').selectOption({ label: 'Laptop' });
    await page.getByLabel('Tên sản phẩm').fill('Máy thử thông số ' + ma);
    await page.getByLabel('Mô tả').fill('Sản phẩm dùng để kiểm thử thông số.');
    await page.getByLabel('Giá bán (đ)').fill('1500000');
    await page.getByLabel('Tồn kho', { exact: true }).fill('5');
    await page.getByLabel('Thông số kỹ thuật').fill('dòng sai định dạng');
    await page.getByRole('button', { name: 'Thêm sản phẩm' }).click();
    await expect(page.getByText('Mỗi dòng thông số cần theo dạng')).toBeVisible();
    await page.getByLabel('Thông số kỹ thuật').fill('Màn hình: 14 inch\nRAM: <b>16 GB</b>');
    await page.getByLabel('Bày ở kệ hàng đầu trang chủ').check();
    await page.getByRole('button', { name: 'Thêm sản phẩm' }).click();
    await expect(page.getByText('Đã thêm sản phẩm')).toBeVisible();
    await expect(page.getByLabel('Bày ở kệ hàng đầu trang chủ')).toBeChecked();
    await page.goto('/san-pham/may-thu-thong-so-' + ma.toLowerCase());
    await expect(page.locator('.key')).toContainText('14 inch');
    await expect(page.locator('.key')).toContainText('<b>16 GB</b>');
    await page.goto('/quan-tri/san-pham?q=' + ma);
    await expect(page.locator('tbody tr')).toContainText('Nổi bật');
    await page.getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Đã xóa sản phẩm')).toBeVisible();
  });
});
