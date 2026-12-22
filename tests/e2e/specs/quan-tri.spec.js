const { test, expect } = require('@playwright/test');
const { PHIEN_ADMIN, PHIEN_NHAN_VIEN, ANH, MAT_KHAU, dangNhap } = require('./tien-ich');

const ma = () => Date.now().toString(36).toUpperCase() + Math.floor(Math.random() * 1000);

test.describe('Quản trị viên', () => {
  test.use({ storageState: PHIEN_ADMIN });

  test('QT01 Dashboard hiện thống kê và thông tin hệ thống', async ({ page }) => {
    await page.goto('/quan-tri');
    for (const nhan of ['Sản phẩm', 'Danh mục', 'Tài khoản', 'Giá trị tồn kho']) {
      await expect(page.locator('.figures dt', { hasText: nhan }).first()).toBeVisible();
    }
    await expect(page.getByRole('heading', { name: 'Thông tin hệ thống' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Thao tác gần đây' })).toBeVisible();
  });

  test('QT02 Thêm, sửa, tìm, xóa sản phẩm và ghi nhật ký', async ({ page }) => {
    const sku = 'KT-' + ma();
    await page.goto('/quan-tri/san-pham/them');
    await page.getByLabel('Mã sản phẩm').fill(sku);
    await page.getByLabel('Danh mục').selectOption({ label: 'Laptop' });
    await page.getByLabel('Tên sản phẩm').fill('Laptop kiểm thử ' + sku);
    await page.getByLabel('Mô tả').fill('Sản phẩm tạo bởi kiểm thử tự động.');
    await page.getByLabel('Giá bán').fill('12345000');
    await page.getByLabel('Tồn kho').fill('7');
    await page.getByLabel('Thêm ảnh').setInputFiles([ANH, ANH]);
    await page.getByRole('button', { name: 'Thêm sản phẩm' }).click();
    await expect(page.getByText('Đã thêm sản phẩm')).toBeVisible();
    await expect(page.locator('.gallery li')).toHaveCount(2);

    await page.getByRole('button', { name: 'Đặt làm ảnh chính' }).click();
    await expect(page.getByText('Đã đổi ảnh chính.')).toBeVisible();
    page.on('dialog', (hop) => hop.accept());
    await page.getByRole('button', { name: 'Xóa ảnh' }).last().click();
    await expect(page.locator('.gallery li')).toHaveCount(1);

    await page.getByLabel('Giá bán').fill('11000000');
    await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
    await expect(page.getByText('Đã lưu thay đổi.')).toBeVisible();
    await page.goto('/san-pham/laptop-kiem-thu-' + sku.toLowerCase());
    await expect(page.locator('.price')).toHaveText('11.000.000 đ');

    await page.goto('/quan-tri/san-pham?q=' + sku);
    await expect(page.locator('tbody tr')).toHaveCount(1);
    await page.getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Đã xóa sản phẩm')).toBeVisible();
    await page.goto('/quan-tri/nhat-ky?q=' + sku);
    const hanhDong = await page.locator('tbody tr td:nth-child(3)').allTextContents();
    expect(hanhDong).toEqual(['Xóa', 'Cập nhật', 'Thêm mới']);
  });

  test('QT03 Báo lỗi khi dữ liệu sản phẩm không hợp lệ', async ({ page }) => {
    await page.goto('/quan-tri/san-pham/them');
    await page.locator('form.panel').evaluate((f) => { f.noValidate = true; });
    await page.getByLabel('Mã sản phẩm').fill('DT-001');
    await page.getByLabel('Giá bán').fill('-5');
    await page.getByRole('button', { name: 'Thêm sản phẩm' }).click();
    await expect(page.getByText('Mã này đã dùng cho sản phẩm khác.')).toBeVisible();
    await expect(page.getByText('Giá bán phải là số nguyên')).toBeVisible();
    await expect(page.getByText('Hãy chọn danh mục.')).toBeVisible();
  });

  test('QT04 Thêm, sửa, xóa danh mục; chặn xóa danh mục còn hàng', async ({ page }) => {
    const ten = 'Kiểm thử ' + ma();
    page.on('dialog', (hop) => hop.accept());
    await page.goto('/quan-tri/danh-muc/them');
    await page.getByLabel('Tên danh mục').fill(ten);
    await page.getByRole('button', { name: 'Thêm danh mục' }).click();
    await page.getByRole('link', { name: ten }).click();
    await page.getByLabel('Tên danh mục').fill(ten + ' mới');
    await page.getByRole('button', { name: 'Lưu danh mục' }).click();
    await page.locator('tr', { hasText: ten + ' mới' }).getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Đã xóa danh mục')).toBeVisible();
    await page.locator('tr', { hasText: 'Máy ảnh' }).getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Hãy chuyển sản phẩm sang danh mục khác')).toBeVisible();
  });

  test('QT05 Quản lý tài khoản và khóa tài khoản đang đăng nhập', async ({ page, browser }) => {
    const ten = 'kt' + ma().toLowerCase();
    page.on('dialog', (hop) => hop.accept());
    await page.goto('/quan-tri/tai-khoan/them');
    await page.getByLabel('Tên đăng nhập').fill(ten);
    await page.getByLabel('Họ tên').fill('Người Kiểm Thử');
    await page.getByLabel('Email').fill(ten + '@volta.example');
    await page.getByLabel('Mật khẩu').fill('KiemThu2026x');
    await page.getByRole('button', { name: 'Thêm tài khoản' }).click();
    await expect(page.getByText('Đã thêm tài khoản')).toBeVisible();

    const khac = await browser.newPage({ storageState: undefined });
    await dangNhap(khac, ten, 'KiemThu2026x');
    await expect(khac.getByRole('heading', { name: 'Sản phẩm' })).toBeVisible();

    await page.getByRole('link', { name: ten }).click();
    await page.getByLabel('Tình trạng').selectOption('0');
    await page.getByRole('button', { name: 'Lưu tài khoản' }).click();
    await expect(page.getByText('Đã lưu tài khoản')).toBeVisible();
    await khac.goto('/quan-tri/san-pham');
    await expect(khac).toHaveURL(/dang-nhap/);
    await khac.close();

    await page.locator('tr', { hasText: ten }).getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Đã xóa tài khoản')).toBeVisible();
  });

  test('QT06 Không tự hạ quyền hoặc tự xóa', async ({ page }) => {
    page.on('dialog', (hop) => hop.accept());
    await page.goto('/quan-tri/tai-khoan');
    await page.locator('tr', { hasText: 'quantri@' }).getByRole('button', { name: 'Xóa' }).click();
    await expect(page.getByText('Bạn không thể xóa tài khoản đang đăng nhập.')).toBeVisible();
    await page.getByRole('link', { name: 'quantri', exact: true }).click();
    await page.getByLabel('Vai trò').selectOption('staff');
    await page.getByRole('button', { name: 'Lưu tài khoản' }).click();
    await expect(page.getByText('Không thể hạ quyền hoặc khóa')).toBeVisible();
  });
});

test.describe('Nhân viên', () => {
  test.use({ storageState: PHIEN_NHAN_VIEN });

  test('QT07 Nhân viên bị chặn khỏi trang của quản trị viên', async ({ page }) => {
    await page.goto('/quan-tri');
    await expect(page).toHaveURL(/san-pham/);
    await expect(page.getByRole('link', { name: 'Tài khoản' })).toHaveCount(0);
    for (const url of ['/quan-tri/tai-khoan', '/quan-tri/nhat-ky', '/quan-tri/tai-khoan/1']) {
      expect((await page.goto(url)).status()).toBe(403);
    }
  });
});

test('QT08 Đăng xuất kết thúc phiên', async ({ page }) => {
  await dangNhap(page, 'thuhuong', MAT_KHAU);
  await page.getByRole('button', { name: 'Đăng xuất' }).click();
  await expect(page).toHaveURL(/dang-nhap/);
  await page.goto('/quan-tri/san-pham');
  await expect(page).toHaveURL(/dang-nhap/);
});
