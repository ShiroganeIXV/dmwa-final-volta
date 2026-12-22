const { test, expect } = require('@playwright/test');
const { dangNhap, PHIEN_ADMIN, PHIEN_BAO_MAT, PHIEN_CHUP, PHIEN_ADMIN_11, PHIEN_ADMIN_12, PHIEN_NHAN_VIEN } = require('./tien-ich');

for (const [nhom, tep] of [['quản trị', PHIEN_ADMIN], ['bảo mật', PHIEN_BAO_MAT], ['chụp màn hình', PHIEN_CHUP], ['v1.1', PHIEN_ADMIN_11], ['v1.2', PHIEN_ADMIN_12]]) test(`Quản trị viên đăng nhập cho nhóm ${nhom}`, async ({ page }) => {
  await dangNhap(page, 'quantri');
  await expect(page.getByRole('heading', { name: 'Tổng quan' })).toBeVisible();
  await page.context().storageState({ path: tep });
});

test('Nhân viên đăng nhập', async ({ page }) => {
  await dangNhap(page, 'hoangnam');
  await expect(page.getByRole('heading', { name: 'Sản phẩm' })).toBeVisible();
  await page.context().storageState({ path: PHIEN_NHAN_VIEN });
});
