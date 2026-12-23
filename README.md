# Volta, website quản lý và giới thiệu thiết bị điện tử

Bài cuối môn Deployment & Maintenance Web Apps. Ứng dụng PHP 8.3, MySQL 8.4, HTML, CSS và JavaScript thuần, đóng gói bằng Docker Compose, chạy sau nginx có HTTPS.

- Website: https://volta-172-93-167-47.sslip.io
- Trang quản trị: https://volta-172-93-167-47.sslip.io/quan-tri/dang-nhap

## 1. Chức năng

| Phân hệ | Chức năng |
|---|---|
| Khách hàng | Danh sách sản phẩm có phân trang, chi tiết sản phẩm, tìm theo tên, lọc theo danh mục và khoảng giá, sắp xếp theo giá và ngày cập nhật |
| Nhân viên | Đăng nhập, quản lý sản phẩm, ảnh sản phẩm và danh mục, đổi mật khẩu; từ v1.1 xuất CSV và lọc sản phẩm sắp hết hàng; từ v1.2 nhập thông số kỹ thuật và chọn sản phẩm bày ở trang chủ |
| Quản trị viên | Toàn bộ quyền của nhân viên, thêm dashboard, tài khoản, phân quyền, nhật ký thao tác, thông tin hệ thống |

## 2. Cấu trúc thư mục

```
app/                 Mã PHP: public (điểm vào, css, js), src (Core, Controllers, Repositories, Services), views, bin
database/            Bản nâng cấp lược đồ, dữ liệu mẫu, ảnh mẫu, volta-mau.sql
docker/              Dockerfile và cấu hình của app (PHP-FPM) và web (nginx)
docker-compose.yml   Cụm dịch vụ db, app, web
docker-compose.dev.yml  Phần bổ sung cho môi trường Development
ops/                 Vhost nginx của máy chủ, đơn vị systemd
scripts/             Cài đặt, triển khai, quay về, sao lưu, phục hồi, giám sát
tests/e2e            Kiểm thử Playwright (chức năng, bảo mật, chụp màn hình)
tests/tai            Kiểm thử tải k6 trước và sau tối ưu
```

## 3. Chạy ở máy phát triển (Development)

Cần Docker và Docker Compose.

```bash
cp .env.example .env
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build --wait
set -a; . ./.env; set +a
docker compose exec -e DB_ROOT_PASSWORD app php bin/migrate.php
docker compose exec -e SEED_PASSWORD app php bin/seed.php
```

Mở http://localhost:8090. Trang quản trị ở `/quan-tri`, tài khoản mẫu `quantri` (quản trị viên) và `hoangnam` (nhân viên), mật khẩu là giá trị `SEED_PASSWORD` trong `.env`.

Mã nguồn được gắn thẳng vào container nên sửa là thấy ngay. MySQL mở ở `127.0.0.1:33090`.

File SQL mẫu `database/volta-mau.sql` có đủ bảng và dữ liệu, mật khẩu mọi tài khoản là `Volta@2026`. Nạp vào cơ sở dữ liệu trống thay cho `migrate.php` và `seed.php`:

```bash
docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" volta' < database/volta-mau.sql
docker compose exec app php bin/nap-anh-mau.php
```

## 4. Khác nhau giữa hai môi trường

| | Development | Production |
|---|---|---|
| Tệp compose | `docker-compose.yml` và `docker-compose.dev.yml` | chỉ `docker-compose.yml` |
| Mã nguồn | gắn từ máy | nằm trong image có gắn số phiên bản |
| Hiện lỗi PHP | có | không, chỉ ghi log |
| Cổng MySQL | mở ở 127.0.0.1 | không mở ra ngoài |
| Bí mật | `.env` mẫu | `/opt/volta/.env` sinh ngẫu nhiên, quyền 600 |

## 5. Triển khai lên máy chủ (Production)

Máy chủ cần Ubuntu 22.04 trở lên, Docker, nginx, certbot.

```bash
curl -fsSLO https://raw.githubusercontent.com/ShiroganeIXV/dmwa-final-volta/main/scripts/cai-dat.sh
bash cai-dat.sh https://github.com/ShiroganeIXV/dmwa-final-volta.git
nano /opt/volta/.env
/opt/volta/ma-nguon/scripts/trien-khai.sh v1.0.0
```

Nạp dữ liệu mẫu lần đầu:

```bash
cd /opt/volta/ma-nguon
docker compose --env-file ../.env exec -e SEED_PASSWORD="$(sed -n 's/^SEED_PASSWORD=//p' ../.env)" app php bin/seed.php
```

Cấu hình tên miền và HTTPS:

```bash
/opt/volta/ma-nguon/scripts/cau-hinh-ten-mien.sh ten-mien-cua-ban
```

Script mở site HTTP, xin chứng chỉ Let's Encrypt, bật HTTPS và tự gỡ site nếu cấu hình nginx lỗi.

Tường lửa chỉ mở SSH, HTTP và HTTPS:

```bash
ufw allow 22/tcp && ufw allow 80/tcp && ufw allow 443/tcp && ufw enable
```

## 6. Vận hành

| Việc | Lệnh |
|---|---|
| Lên phiên bản | `scripts/trien-khai.sh v1.2.0` |
| Quay về phiên bản trước | `scripts/rollback.sh` hoặc `scripts/rollback.sh v1.0.0` |
| Sao lưu ngay | `scripts/sao-luu.sh` |
| Phục hồi toàn bộ | `scripts/phuc-hoi.sh moi-nhat` |
| Chỉ lấy lại sản phẩm bị xóa | `scripts/phuc-hoi.sh moi-nhat san-pham` |
| Xem giám sát | `tail /opt/volta/var/giam-sat.csv` |
| Xem cảnh báo | `tail /opt/volta/var/canh-bao.log` |
| Log ứng dụng | `docker compose exec app sh -c 'tail /var/www/storage/logs/*.log'` |
| Log web server | `docker compose logs web` |

`trien-khai.sh` tự sao lưu, build image, nâng cấp cơ sở dữ liệu, kiểm tra `/health` và tự quay về phiên bản cũ nếu phiên bản mới không khỏe. Các bản nâng cấp chỉ thêm cột hoặc chỉ mục nên phiên bản cũ vẫn chạy được trên lược đồ mới.

Ba bộ hẹn giờ và dịch vụ systemd: `volta-khoi-dong` bật cụm khi máy khởi động, `volta-giam-sat` chạy mỗi phút, `volta-sao-luu` chạy lúc 02:00 giờ Việt Nam và giữ 14 ngày. Tạo tệp `/opt/volta/var/bao-tri` để tạm ngưng tự khởi động lại khi cần bảo trì.

## 7. Kiểm thử

```bash
cd tests/e2e && npm ci && npx playwright install chromium && npm test
bash tests/tai/chay.sh
```

`tests/tai/chay.sh` dựng một cụm riêng với 20.000 sản phẩm, đo 10, 50 và 100 người dùng ảo trong 60 giây ở hai trạng thái trước và sau tối ưu rồi tự dọn.

## 8. Quy trình tự động

1. `scripts/kiem-tra.sh`: lấy đúng mã của một commit hoặc tag, dựng một cụm sạch, kiểm tra cú pháp, tạo bảng, nạp dữ liệu rồi chạy toàn bộ Playwright. Lệnh trả mã lỗi khác 0 nếu có bước không đạt.
2. Gắn tag và đẩy lên GitHub.
3. `scripts/trien-khai.sh <tag>` trên máy chủ: sao lưu, build, nâng cấp cơ sở dữ liệu, kiểm tra sức khỏe, tự quay về khi lỗi.

`ops/github-actions/ci.yml` là bản GitHub Actions tương đương bước 1. Chép tệp này vào `.github/workflows/` để GitHub tự chạy mỗi lần đẩy mã.

## 9. Lịch sử phiên bản

| Phiên bản | Nội dung |
|---|---|
| v1.0.0 | Đủ chức năng cửa hàng và quản trị |
| v1.1.0 | Xuất danh sách sản phẩm ra CSV theo bộ lọc, đặt mức báo và thống kê sản phẩm sắp hết hàng |
| v1.2.0 | Giao diện mới, thông số kỹ thuật và bộ ảnh cho từng sản phẩm, kệ hàng nổi bật ở trang chủ, danh mục mẫu 116 sản phẩm đang bán trên thị trường |

## 10. Ảnh sản phẩm

Ảnh, thông số và giá tham khảo lấy từ trang CellphoneS ngày 22/12/2026, chỉ dùng cho bài tập. Bản quyền ảnh thuộc hãng sản xuất và cửa hàng. Đường dẫn gốc ghi trong `database/san-pham.json` và ở từng trang sản phẩm. Tồn kho là số liệu mẫu.

Bộ thu thập nằm ở `tools/du-lieu`, chạy lần lượt `tai-ve.py`, `loc-anh.py`, `tao-du-lieu.py` (cần Pillow, OpenCV). Máy chủ đã có dữ liệu cũ thì sao lưu rồi thay danh mục mẫu bằng lệnh sau; tài khoản và nhật ký được giữ:

```bash
docker compose --env-file ../.env exec -u www-data app php bin/nap-lai-san-pham.php --xac-nhan
```
