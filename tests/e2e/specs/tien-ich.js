const path = require('path');

const MAT_KHAU = process.env.SEED_PASSWORD || 'Volta@2026';
const PHIEN_ADMIN = path.join(__dirname, '..', 'test-results', 'phien-admin.json');
const PHIEN_BAO_MAT = path.join(__dirname, '..', 'test-results', 'phien-bao-mat.json');
const PHIEN_ADMIN_11 = path.join(__dirname, '..', 'test-results', 'phien-admin-11.json');
const PHIEN_ADMIN_12 = path.join(__dirname, '..', 'test-results', 'phien-admin-12.json');
const PHIEN_CHUP = path.join(__dirname, '..', 'test-results', 'phien-chup.json');
const PHIEN_NHAN_VIEN = path.join(__dirname, '..', 'test-results', 'phien-nhan-vien.json');
const ANH = path.join(__dirname, '..', '..', '..', 'database', 'seed-images', 'iphone-15-43152-1.webp');
const THU_MUC_ANH = process.env.THU_MUC_ANH || path.join(__dirname, '..', '..', '..', 'screenshots');

async function dangNhap(page, tenDangNhap, matKhau = MAT_KHAU) {
  await page.goto('/quan-tri/dang-nhap');
  await page.getByLabel('Tên đăng nhập').fill(tenDangNhap);
  await page.getByLabel('Mật khẩu').fill(matKhau);
  await page.getByRole('button', { name: 'Đăng nhập' }).click();
}

module.exports = { MAT_KHAU, PHIEN_ADMIN, PHIEN_BAO_MAT, PHIEN_CHUP, PHIEN_ADMIN_11, PHIEN_ADMIN_12, PHIEN_NHAN_VIEN, ANH, THU_MUC_ANH, dangNhap };
