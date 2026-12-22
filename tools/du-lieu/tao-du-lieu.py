import html
import json
import re
from pathlib import Path

import cv2
import numpy as np
from PIL import Image, ImageChops

GOC = Path(__file__).resolve().parents[2]
DAY = Path(__file__).resolve().parent
KHO = GOC / 'var' / 'thu-thap'
LOC = GOC / 'var' / 'anh-loc'
RA = GOC / 'database' / 'seed-images'

THONG_SO = {
    'DT': [('Màn hình', 'display_size'), ('RAM', 'memory_internal'), ('Bộ nhớ', 'storage'), ('Chip', 'chipset'), ('Pin', 'battery'), ('Camera sau', 'camera_primary'), ('Camera trước', 'camera_secondary'), ('Tần số quét', 'mobile_tan_so_quet'), ('Công nghệ màn hình', 'mobile_type_of_display'), ('Độ phân giải', 'display_resolution'), ('Sạc', 'mobile_cong_nghe_sac'), ('Cổng sạc', 'mobile_cong_sac'), ('Kháng nước, bụi', 'mobile_khang_nuoc_bui'), ('Mạng', 'loai_mang'), ('SIM', 'sim'), ('Hệ điều hành', 'os_version'), ('Kích thước', 'dimensions'), ('Khối lượng', 'product_weight')],
    'LT': [('Màn hình', 'display_size'), ('RAM', 'laptop_ram'), ('Ổ cứng', 'hdd_sdd'), ('CPU', 'cpu'), ('Đồ họa', 'vga'), ('Độ phân giải', 'display_resolution'), ('Tần số quét', 'laptop_tan_so_quet'), ('Tấm nền', 'laptop_tam_nen_man_hinh'), ('Loại RAM', 'laptop_loai_ram'), ('Pin', 'battery'), ('Webcam', 'laptop_camera_webcam'), ('Wi-Fi', 'wlan'), ('Bluetooth', 'bluetooth'), ('Hệ điều hành', 'os_version'), ('Kích thước', 'dimensions'), ('Khối lượng', 'product_weight')],
    'MB': [('Màn hình', 'display_size'), ('RAM', 'memory_internal'), ('Bộ nhớ', 'storage'), ('Chip', 'chipset'), ('Pin', 'battery'), ('Camera sau', 'camera_primary'), ('Camera trước', 'camera_secondary'), ('Công nghệ màn hình', 'mobile_type_of_display'), ('Độ phân giải', 'display_resolution'), ('Sạc', 'mobile_cong_nghe_sac'), ('Cổng sạc', 'mobile_cong_sac'), ('Âm thanh', 'mobile_am_thanh'), ('Wi-Fi', 'wlan'), ('Bluetooth', 'bluetooth'), ('Hệ điều hành', 'os_version'), ('Kích thước', 'dimensions'), ('Khối lượng', 'product_weight')],
    'DH': [('Màn hình', 'smart_watch_kich_thuoc_man'), ('Tấm nền', 'display_type'), ('Chống nước', 'smart_watch_filter_chong_nuoc'), ('Thời lượng pin', 'smart_watch_pin'), ('Đường kính mặt', 'smart_watch_duong_kinh_mat'), ('Vật liệu viền', 'case_material'), ('Mặt kính', 'smart_watch_chat_lieu_mat'), ('Dây đeo', 'strap_material'), ('Độ phân giải', 'smart_watch_do_phan_giai'), ('Dung lượng pin', 'smart_watch_dung_luong_pin'), ('Nghe gọi', 'smart_watch_nghe_goi'), ('Tương thích', 'smart_watch_tuong_thich'), ('Môn thể thao', 'smart_watch_filter_sport_mode'), ('Khối lượng', 'smart_watch_kich_trong_luong')],
    'AT': [('Công suất', 'loa_cong_suat'), ('Bluetooth', 'tai_nghe_bluetooth'), ('Bluetooth', 'loa_bluetooth'), ('Thời lượng pin', 'tai_nghe_thoi_luong_dung_pin'), ('Thời lượng pin', 'loa_thoi_luong_pin'), ('Chống nước', 'loa_chong_nuoc'), ('Kiểu đeo', 'tai_nghe_thiet_ke'), ('Tính năng', 'tai_nghe_tinh_nang'), ('Tính năng', 'loa_tinh_nang'), ('Micro', 'tai_nghe_micro'), ('Thời gian sạc', 'tai_nghe_thoi_gian_sac'), ('Thời gian sạc', 'loa_thoi_gian_sac'), ('Cổng sạc', 'tai_nghe_cong_sac'), ('Cổng sạc', 'loa_cong_sac'), ('Dải tần', 'loa_tan_so'), ('Điều khiển', 'tai_nghe_dieu_khien'), ('Ứng dụng', 'tai_nghe_ung_dung'), ('Ứng dụng', 'loa_ung_dung_ket_noi'), ('Khối lượng', 'trong_luong_tai_nghe')],
    'MA': [('Độ phân giải ảnh', 'may_anh_so_luong_diem_anh'), ('Cảm biến', 'may_anh_loai_cam_bien_t'), ('Quay phim', 'may_anh_video'), ('Quay phim', 'cam_ht_video'), ('Cảm biến', 'cam_ht_cam_bien'), ('Pin', 'cam_ht_pin'), ('Chống rung', 'cam_ht_chong_rung'), ('Loại máy', 'may_anh_loai'), ('Ngàm ống kính', 'may_anh_loai_ong_kinh'), ('Độ nhạy sáng ISO', 'may_anh_do_nhay_iso'), ('Màn hình', 'may_anh_loai_man_hinh'), ('Màn hình', 'cam_ht_man_hinh'), ('Chống rung', 'may_anh_chong_rung'), ('Chụp liên tục', 'may_anh_toc_do_chup_lien_tuc'), ('Màn trập', 'may_anh_man_trap'), ('Thẻ nhớ', 'may_anh_khe_the_nho'), ('Thẻ nhớ', 'cam_ht_bo_nho'), ('Kết nối', 'may_anh_ket_noi_khong_day'), ('Kết nối', 'cam_ht_khong_day'), ('Pin', 'may_anh_pin'), ('Kích thước', 'may_anh_kich_thuoc'), ('Kích thước', 'dimensions'), ('Khối lượng', 'may_anh_trong_luong'), ('Khối lượng', 'product_weight')],
    'GM': [('Tương thích', 'accessory_tuong_thich'), ('Độ phân giải', 'display_resolution'), ('Pin', 'dung_luong_pin'), ('Pin', 'battery'), ('CPU', 'cpu'), ('Đồ họa', 'gpu'), ('Bộ nhớ', 'android_box_bo_nho'), ('Thời gian sạc', 'pk_thoi_gian_sac'), ('Cảm biến', 'sensors'), ('Cổng kết nối', 'ports_slots'), ('Kích thước', 'dimensions'), ('Khối lượng', 'product_weight')],
    'TM': [('Lực hút', 'robot_luc_hut'), ('Độ phân giải', 'cam_an_do_phan_giai'), ('Diện tích', 'mlkk_dien_tich'), ('Pin', 'robot_pin'), ('Góc xoay', 'cam_an_goc_xoay'), ('Tầm nhìn đêm', 'cam_an_tam_nhin'), ('Lượng gió', 'mlkk_luong_gio'), ('Độ ồn', 'mlkk_do_on'), ('Màng lọc', 'mlkk_mang_loc'), ('Dung tích nước', 'robot_dung_tich_nuoc'), ('Chế độ hút', 'robot_che_do_hut'), ('Kết nối', 'cam_an_ket_noi'), ('Lưu trữ', 'cam_an_bo_nho'), ('Nguồn điện', 'cam_an_nguon'), ('Ứng dụng', 'nha_thong_minh_ung_dung'), ('Ứng dụng', 'cam_an_app'), ('Ứng dụng', 'mlkk_app'), ('Công suất', 'mlkk_cong_suat'), ('Kích thước', 'robot_kich_thuoc'), ('Kích thước', 'cam_an_kich_thuoc'), ('Kích thước', 'mlkk_kich_thuoc'), ('Khối lượng', 'robot_trong_luong'), ('Khối lượng', 'cam_an_trong_luong'), ('Khối lượng', 'mlkk_trong_luong')],
}
MO_DAU = {
    'DT': 'là điện thoại thông minh', 'LT': 'là máy tính xách tay', 'MB': 'là máy tính bảng', 'DH': 'là đồng hồ thông minh',
    'AT': 'là thiết bị âm thanh', 'MA': 'là thiết bị ghi hình', 'GM': 'là thiết bị chơi game', 'TM': 'là thiết bị cho nhà thông minh',
}
VUT = {'', '-', 'không', 'có', 'không công bố', 'khác', 'đang cập nhật', 'không có', 'hãng không công bố', 'no_selection', 'no', 'yes'}
NOI_BAT = {'125121', '125698', '125581', '141656', '127021', '118357'}


def sach(tho):
    van_ban = re.sub(r'<br\s*/?>|</p>|</li>|</div>|</h\d>', '\n', html.unescape(tho))
    van_ban = re.sub(r'<[^>]+>', '', van_ban).replace('\t', ' ').replace('\r', '\n').replace('\xa0', ' ')
    dong = [re.sub(r'\s+', ' ', d).strip(' .,;•-') for d in van_ban.split('\n')]
    dong = [re.sub(r'\s+,', ',', d) for d in dong if d.lower() not in VUT]
    ket = ''
    for d in dong:
        thu = f'{ket}; {d}' if ket else d
        if len(thu) > 110 and ket:
            break
        ket = thu
    if len(ket) > 130:
        cat = ket[:130]
        ket = cat[:max(cat.rfind(','), cat.rfind(';'), cat.rfind(' (')) if max(cat.rfind(','), cat.rfind(';'), cat.rfind(' (')) > 40 else cat.rfind(' ')].rstrip(' ,;(')
    ket = re.sub(r'\binches\b', 'inch', ket)
    ket = re.sub(r'^(\d+(?:[.,]\d+)?)(GB|TB|g|kg|mAh|Kg)\b', lambda m: f"{m[1]} {m[2].replace('Kg', 'kg')}", ket)
    return ket.rstrip(':')


def thong_so(nhom, thuoc_tinh):
    dong, da_co = [], set()
    for nhan, khoa in THONG_SO[nhom]:
        gia_tri = sach(str(thuoc_tinh.get(khoa) or ''))
        if gia_tri and nhan not in da_co and gia_tri.lower() not in VUT:
            da_co.add(nhan)
            gia_tri = re.sub(rf'^{re.escape(nhan)}:?\s+', '', gia_tri, flags=re.I)
            gia_tri = re.sub(r'^P68', 'IP68', gia_tri)
            gia_tri = re.sub(r'^phiên bản ', '', gia_tri)
            gia_tri = gia_tri[0].upper() + gia_tri[1:] if re.match(r'[^\W\d_][^A-Z\d]', gia_tri) else gia_tri
            dong.append((nhan, gia_tri))
    return dong


def mo_ta(ten, nhom, dong):
    y = [f'{nhan[0].lower() + nhan[1:] if nhan not in ("RAM", "CPU") else nhan} {gia_tri}' for nhan, gia_tri in dong if len(gia_tri) <= 48][:5]
    cau = f'{ten} {MO_DAU[nhom]}'
    return cau + '.' + (' Thông số chính: ' + ', '.join(y) + '.' if y else '')


def main():
    chon_anh = {ma: [int(i) for i in so.split(',')] for ma, so in (p.split(':') for p in (DAY / 'chon-anh.txt').read_text('utf8').split())}
    ps5 = cv2.imread(str(LOC / '70923-0.webp'))
    if ps5 is None:
        goc = cv2.imdecode(np.fromfile(str(KHO / '70923-0.goc'), np.uint8), cv2.IMREAD_COLOR)[235:510, 8:408]
        khung = np.full((420, 420, 3), 255, np.uint8)
        khung[72:347, 10:410] = goc
        cv2.imwrite(str(LOC / '70923-0.webp'), khung, [cv2.IMWRITE_WEBP_QUALITY, 92])
    for cu in RA.glob('*.webp'):
        cu.unlink()
    ds = []
    for dong in (DAY / 'chon.txt').read_text('utf8').splitlines():
        if not dong.strip():
            continue
        nhom, ma, ten = dong.strip().split('|')
        x = json.loads((KHO / f'{ma}.json').read_text('utf8'))
        slug = re.sub(r'\.html$', '', x['general']['url_path'])
        anh = []
        for thu_tu, so in enumerate(chon_anh[ma], 1):
            ten_anh = f'{slug[:60]}-{ma}-{thu_tu}.webp'
            hinh = Image.open(LOC / f'{ma}-{so}.webp').convert('RGB')
            hinh = hinh.crop(ImageChops.difference(hinh, Image.new('RGB', hinh.size, 'white')).convert('L').point(lambda v: 255 if v > 8 else 0).getbbox())
            hinh.thumbnail((800, 800), Image.LANCZOS)
            hinh.save(RA / ten_anh, quality=80, method=6)
            anh.append(ten_anh)
        ts = thong_so(nhom, x['general']['attributes'])
        gia = int(x['filterable']['special_price'] or x['filterable']['price'])
        ds.append({'cat': nhom, 'name': ten, 'price': gia, 'desc': mo_ta(ten, nhom, ts), 'specs': '\n'.join(f'{a}: {b}' for a, b in ts), 'featured': ma in NOI_BAT, 'images': anh, 'credit': 'CellphoneS, bản quyền thuộc hãng sản xuất và cửa hàng', 'source': f"https://cellphones.com.vn/{x['general']['url_path']}"})
    (GOC / 'database' / 'san-pham.json').write_text(json.dumps(ds, ensure_ascii=False, indent=1), 'utf8')
    print(len(ds), 'sản phẩm,', sum(len(d['images']) for d in ds), 'ảnh')


if __name__ == '__main__':
    main()
