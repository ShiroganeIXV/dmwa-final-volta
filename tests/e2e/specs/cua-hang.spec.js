const { test, expect } = require('@playwright/test');

const gia = async (page) => (await page.locator('.card-price').allTextContents()).map((t) => Number(t.replace(/\D/g, '')));

test('CH01 Trang chủ hiện danh mục và sản phẩm mới', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { level: 1 })).toContainText(/thiết bị điện\stử/);
  expect(await page.locator('.cats li').count()).toBeGreaterThanOrEqual(5);
  await expect(page.locator('.latest .card')).toHaveCount(8);
});

test('CH02 Danh sách có phân trang', async ({ page }) => {
  await page.goto('/san-pham');
  await expect(page.locator('.card')).toHaveCount(12);
  const dau = await page.locator('.card-name').first().textContent();
  await page.getByRole('link', { name: 'Sau' }).click();
  await expect(page).toHaveURL(/trang=2/);
  await expect(page.locator('.pages b')).toHaveText('2');
  expect(await page.locator('.card-name').first().textContent()).not.toBe(dau);
});

test('CH03 Tìm kiếm theo tên', async ({ page }) => {
  await page.goto('/');
  await page.getByLabel('Tìm sản phẩm').fill('galaxy s2');
  await page.getByRole('button', { name: 'Tìm' }).click();
  const ten = await page.locator('.card-name').allTextContents();
  expect(ten.length).toBeGreaterThan(0);
  ten.forEach((t) => expect(t).toMatch(/Galaxy S2/i));
});

test('CH04 Lọc theo danh mục và khoảng giá', async ({ page }) => {
  await page.goto('/san-pham');
  await page.getByLabel('Danh mục', { exact: true }).selectOption('may-anh');
  await page.getByLabel('Giá từ').fill('20.000.000');
  await page.getByLabel('Giá đến').fill('40.000.000');
  await page.getByRole('button', { name: 'Áp dụng' }).click();
  await expect(page.getByRole('heading', { name: 'Máy ảnh' })).toBeVisible();
  const so = await gia(page);
  expect(so.length).toBeGreaterThan(0);
  so.forEach((n) => { expect(n).toBeGreaterThanOrEqual(20000000); expect(n).toBeLessThanOrEqual(40000000); });
});

test('CH05 Sắp xếp theo giá tăng và giảm', async ({ page }) => {
  await page.goto('/san-pham?sap-xep=gia-tang');
  const tang = await gia(page);
  expect(tang).toEqual([...tang].sort((a, b) => a - b));
  await page.goto('/san-pham?sap-xep=gia-giam');
  const giam = await gia(page);
  expect(giam).toEqual([...giam].sort((a, b) => b - a));
});

test('CH06 Sắp xếp theo ngày cập nhật', async ({ page }) => {
  const ngay = async (url) => {
    await page.goto(url);
    await page.locator('.card a').first().click();
    const [n, g] = (await page.locator('.spec div', { hasText: 'Cập nhật' }).locator('dd').textContent()).split(' ');
    return n.split('/').reverse().join('-') + ' ' + g;
  };
  expect((await ngay('/san-pham?sap-xep=moi-cap-nhat')) > (await ngay('/san-pham?sap-xep=cu-nhat'))).toBe(true);
});

test('CH07 Trang chi tiết có đủ thông tin', async ({ page }) => {
  await page.goto('/san-pham/iphone-15-128gb');
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('iPhone 15 128GB');
  await expect(page.locator('.price')).toContainText('đ');
  for (const nhan of ['Mã sản phẩm', 'Danh mục', 'Ngày tạo', 'Cập nhật']) {
    await expect(page.locator('.spec dt', { hasText: nhan })).toBeVisible();
  }
  expect(await page.locator('.detail-img img').evaluate((i) => i.naturalWidth)).toBeGreaterThan(100);
});

test('CH08 Không có kết quả và khoảng giá ngược', async ({ page }) => {
  await page.goto('/san-pham?q=khongcosanphamnay');
  await expect(page.getByText('Chưa có sản phẩm phù hợp.')).toBeVisible();
  await page.goto('/san-pham?gia-tu=9000000&gia-den=1000000');
  await expect(page.getByText('Giá từ đang lớn hơn giá đến')).toBeVisible();
});

test('CH09 Trang không tồn tại trả 404', async ({ page }) => {
  expect((await page.goto('/san-pham/khong-ton-tai')).status()).toBe(404);
  await expect(page.getByRole('heading', { name: 'Không tìm thấy trang' })).toBeVisible();
});
