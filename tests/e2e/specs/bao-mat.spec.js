const { test, expect } = require('@playwright/test');
const { PHIEN_BAO_MAT, dangNhap } = require('./tien-ich');

test('BM01 SQL Injection ở ô tìm kiếm và bộ lọc không làm lộ dữ liệu', async ({ request }) => {
  for (const chuoi of ["' OR '1'='1", "1' UNION SELECT username,password_hash FROM users-- ", '"; DROP TABLE products;--', "') OR SLEEP(5)#"]) {
    const batDau = Date.now();
    const tra = await request.get('/san-pham', { params: { q: chuoi, 'danh-muc': chuoi, 'gia-tu': chuoi, 'sap-xep': chuoi, trang: chuoi } });
    expect(tra.status()).toBe(200);
    const noiDung = await tra.text();
    expect(noiDung).not.toMatch(/argon2id|SQLSTATE|syntax/i);
    expect(Date.now() - batDau).toBeLessThan(4000);
  }
  expect((await request.get('/san-pham')).status()).toBe(200);
});

test('BM02 SQL Injection ở form đăng nhập bị từ chối', async ({ page }) => {
  await dangNhap(page, "admin' OR '1'='1' -- ", "' OR '1'='1");
  await expect(page.getByRole('alert')).toContainText('chưa đúng');
});

test('BM03 XSS phản chiếu bị mã hóa', async ({ page }) => {
  let chay = false;
  page.on('dialog', (hop) => { chay = true; hop.dismiss(); });
  await page.goto('/san-pham?q=' + encodeURIComponent('"><script>alert(1)</script><img src=x onerror=alert(2)>'));
  await expect(page.locator('main')).toContainText('<script>alert(1)</script>');
  expect(chay).toBe(false);
});

test.describe('Khi đã đăng nhập', () => {
  test.use({ storageState: PHIEN_BAO_MAT });

  test('BM04 XSS lưu trữ trong danh mục bị mã hóa', async ({ page }) => {
    let canhBao = 0;
    page.on('dialog', (hop) => { if (!hop.message().startsWith('Xóa danh mục')) canhBao += 1; hop.accept(); });
    const ten = '<img src=x onerror=alert(1)>' + Date.now();
    await page.goto('/quan-tri/danh-muc/them');
    await page.getByLabel('Tên danh mục').fill(ten);
    await page.getByRole('button', { name: 'Thêm danh mục' }).click();
    await expect(page.getByRole('link', { name: ten })).toBeVisible();
    await page.goto('/');
    await expect(page.locator('.cats')).toContainText(ten);
    await page.goto('/quan-tri/danh-muc');
    await page.locator('tr', { hasText: ten }).getByRole('button', { name: 'Xóa' }).click();
    await expect(page.locator('.flash')).toContainText('Đã xóa');
    expect(canhBao).toBe(0);
  });

  test('BM05 POST thiếu hoặc sai CSRF token bị chặn', async ({ request }) => {
    for (const form of [{ name: 'Không token' }, { name: 'Sai token', _token: 'a'.repeat(64) }]) {
      expect((await request.post('/quan-tri/danh-muc/them', { form, maxRedirects: 0 })).status()).toBe(419);
    }
    expect(await (await request.get('/quan-tri/danh-muc')).text()).not.toContain('Không token');
  });

  test('BM06 Chỉ nhận tệp ảnh thật', async ({ page }) => {
    const tep = [
      ['shell.php', 'application/x-php', '<?php echo 1;'],
      ['shell.jpg', 'image/jpeg', '<?php echo 1;'],
      ['anh.svg', 'image/svg+xml', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    ];
    for (const [name, mimeType, noiDung] of tep) {
      await page.goto('/quan-tri/san-pham/1');
      await page.getByLabel('Thêm ảnh').setInputFiles({ name, mimeType, buffer: Buffer.from(noiDung) });
      await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
      await expect(page.getByText('Chỉ nhận ảnh JPG, PNG hoặc WebP.')).toBeVisible();
    }
    await page.goto('/quan-tri/san-pham/1');
    await page.getByLabel('Thêm ảnh').setInputFiles({ name: 'to.jpg', mimeType: 'image/jpeg', buffer: Buffer.alloc(3.5 * 1024 * 1024, 1) });
    await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
    await expect(page.getByText('Ảnh vượt quá 3 MB')).toBeVisible();
  });
});

test('BM07 Khóa tạm sau 5 lần đăng nhập sai', async ({ page }) => {
  const ten = 'khongco' + Date.now();
  for (let lan = 1; lan <= 5; lan += 1) {
    await dangNhap(page, ten, 'sai-mat-khau');
    await expect(page.getByRole('alert')).toContainText(lan < 5 ? `Còn ${5 - lan} lần thử` : 'tạm khóa 15 phút');
  }
  await dangNhap(page, ten, 'sai-mat-khau');
  await expect(page.getByRole('alert')).toContainText('Đăng nhập sai quá nhiều lần');
});

test('BM08 Tiêu đề bảo mật và cookie phiên', async ({ request }) => {
  const tra = await request.get('/quan-tri/dang-nhap');
  const dau = tra.headers();
  expect(dau['x-content-type-options']).toBe('nosniff');
  expect(dau['x-frame-options']).toBe('DENY');
  expect(dau['content-security-policy']).toContain("script-src 'self'");
  expect(dau['x-powered-by']).toBeUndefined();
  expect(dau.server || '').not.toMatch(/\d/);
  expect(dau['set-cookie']).toMatch(/HttpOnly/i);
  expect(dau['set-cookie']).toMatch(/SameSite=Lax/i);
});

test('BM09 Không truy cập được tệp nhạy cảm', async ({ request }) => {
  for (const url of ['/.env', '/.git/config', '/../src/bootstrap.php', '/bin/seed.php', '/uploads/', '/uploads/x.php', '/docker-compose.yml', '/database/volta-mau.sql']) {
    const tra = await request.get(url);
    expect([400, 403, 404]).toContain(tra.status());
    expect(await tra.text()).not.toMatch(/DB_PASSWORD|<\?php/);
  }
});

test('BM10 Mã phiên đổi sau khi đăng nhập', async ({ page }) => {
  await page.goto('/quan-tri/dang-nhap');
  const phien = async () => (await page.context().cookies()).find((c) => c.name === 'volta_phien').value;
  const truoc = await phien();
  await dangNhap(page, 'ngocmai');
  await expect(page.getByRole('heading', { name: 'Sản phẩm' })).toBeVisible();
  expect(await phien()).not.toBe(truoc);
});
