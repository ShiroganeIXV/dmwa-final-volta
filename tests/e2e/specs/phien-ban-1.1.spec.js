const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { PHIEN_ADMIN_11 } = require('./tien-ich');

test.use({ storageState: PHIEN_ADMIN_11 });

const taiCsv = async (page) => {
  const [tep] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: 'Xuất CSV' }).click()]);
  return { ten: tep.suggestedFilename(), noiDung: fs.readFileSync(await tep.path(), 'utf8') };
};

test('V11-01 Xuất CSV đủ dòng, đúng tiếng Việt', async ({ page }) => {
  await page.goto('/quan-tri/san-pham?danh-muc=6');
  const tong = Number((await page.locator('main > p.muted').textContent()).replace(/\D/g, ''));
  const { ten, noiDung } = await taiCsv(page);
  expect(ten).toMatch(/^san-pham-\d{8}-\d{6}\.csv$/);
  expect(noiDung.charCodeAt(0)).toBe(0xfeff);
  const dong = noiDung.trim().split('\n');
  expect(dong[0]).toContain('Tên sản phẩm');
  expect(dong.length - 1).toBe(tong);
  expect(noiDung).toContain('Máy ảnh');
});

test('V11-02 Lọc và thống kê sản phẩm sắp hết hàng', async ({ page }) => {
  await page.goto('/quan-tri');
  const so = Number(await page.locator('.figures div', { hasText: 'Sắp hết hàng' }).locator('dd').first().textContent());
  expect(so).toBeGreaterThan(0);
  await page.getByRole('link', { name: /Xem tất cả .* sắp hết/ }).click();
  await expect(page.locator('main > p.muted')).toHaveText(`${so} sản phẩm`);
  for (const ton of await page.locator('tbody td:nth-child(6)').allTextContents()) {
    expect(Number(ton)).toBeLessThanOrEqual(10);
  }
});

test('V11-03 CSV không chạy công thức và có ghi nhật ký', async ({ page }) => {
  page.on('dialog', (hop) => hop.accept());
  const ma = 'CSV-' + Date.now();
  await page.goto('/quan-tri/san-pham/them');
  await page.getByLabel('Mã sản phẩm').fill(ma);
  await page.getByLabel('Danh mục').selectOption({ label: 'Laptop' });
  await page.getByLabel('Tên sản phẩm').fill('=HYPERLINK("http://a.example") ' + ma);
  await page.getByLabel('Mô tả').fill('Kiểm tra chống chèn công thức.');
  await page.getByLabel('Giá bán').fill('1000000');
  await page.getByLabel('Tồn kho').fill('3');
  await page.getByLabel('Báo sắp hết khi còn').fill('5');
  await page.getByRole('button', { name: 'Thêm sản phẩm' }).click();
  await page.goto('/quan-tri/san-pham?q=' + ma);
  await expect(page.locator('.tag-low')).toHaveText('3');
  const { noiDung } = await taiCsv(page);
  expect(noiDung).toContain(`"'=HYPERLINK(""http://a.example"") ${ma}"`);
  await page.getByRole('button', { name: 'Xóa' }).click();
  await expect(page.locator('.flash')).toContainText('Đã xóa sản phẩm');
  await page.goto('/quan-tri/nhat-ky?hanh-dong=export');
  await expect(page.locator('tbody tr').first()).toContainText('sản phẩm ra CSV');
});
