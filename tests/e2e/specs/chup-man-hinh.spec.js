const { test, expect } = require('@playwright/test');
const path = require('path');
const { PHIEN_CHUP, THU_MUC_ANH } = require('./tien-ich');

const chup = async (page, ten) => {
  await page.evaluate(async () => {
    document.querySelectorAll('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; });
    await Promise.all([...document.images].map((i) => i.decode().catch(() => null)));
    await document.fonts.ready;
  });
  const hong = await page.evaluate(() => [...document.images].filter((i) => !i.naturalWidth).map((i) => i.src));
  expect(hong).toEqual([]);
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth), { timeout: 3000 }).toBeLessThanOrEqual(0);
  await page.screenshot({ path: path.join(THU_MUC_ANH, ten + '.png'), fullPage: true });
};

const CONG_KHAI = [['01-trang-chu', '/'], ['02-danh-sach', '/san-pham'], ['03-loc-may-anh', '/san-pham?danh-muc=may-anh&gia-tu=20000000&gia-den=40000000&sap-xep=gia-tang'], ['04-tim-kiem', '/san-pham?q=galaxy'], ['05-chi-tiet', '/san-pham/iphone-15-128gb'], ['06-khong-tim-thay', '/khong-co-trang-nay'], ['07-dang-nhap', '/quan-tri/dang-nhap']];
const QUAN_TRI = [['08-tong-quan', '/quan-tri'], ['09-san-pham', '/quan-tri/san-pham'], ['10-sua-san-pham', '/quan-tri/san-pham?q=iPhone+17+Pro', 'td a'], ['11-danh-muc', '/quan-tri/danh-muc'], ['12-tai-khoan', '/quan-tri/tai-khoan'], ['13-them-tai-khoan', '/quan-tri/tai-khoan/them'], ['14-nhat-ky', '/quan-tri/nhat-ky'], ['15-doi-mat-khau', '/quan-tri/mat-khau'], ['16-sap-het-hang', '/quan-tri/san-pham?ton-kho=sap-het']];

for (const [nhom, danhSach, phien] of [['cong khai', CONG_KHAI, undefined], ['quan tri', QUAN_TRI, PHIEN_CHUP]]) {
  test.describe(nhom, () => {
    test.use({ storageState: phien });
    for (const [ten, url, bam] of danhSach) {
      test(`AN ${ten}`, async ({ page }) => {
        await page.goto(url);
        if (bam) {
          await page.locator(bam).first().click();
          await expect(page.locator('.gallery li').first()).toBeVisible();
        }
        await chup(page, ten);
        await page.setViewportSize({ width: 390, height: 844 });
        await chup(page, ten + '-dien-thoai');
      });
    }
  });
}
