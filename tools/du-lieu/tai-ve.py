import json
import re
import sys
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

GOC = Path(__file__).resolve().parents[2]
KHO = GOC / 'var' / 'thu-thap'
API = 'https://api.cellphones.com.vn/v2/graphql/query'
CDN = 'https://cdn2.cellphones.com.vn/insecure/rs:fill:1000:0/q:95/plain/https://cellphones.com.vn/media/catalog/product'
DAU = {'User-Agent': 'Mozilla/5.0', 'Content-Type': 'application/json'}
TOI_DA_ANH = 11


def tai(url, than=None):
    for lan in range(3):
        try:
            return urllib.request.urlopen(urllib.request.Request(url, than, DAU), timeout=40).read()
        except Exception:
            if lan == 2:
                raise


def thong_tin(ma):
    truy_van = 'query{product(id:%s,provinceId:30){general{product_id name attributes url_path}filterable{price special_price thumbnail}}}' % ma
    return json.loads(tai(API, json.dumps({'query': truy_van, 'variables': {}}).encode()))['data']['product']


def bo_anh(duong_dan):
    trang = tai('https://cellphones.com.vn/' + duong_dan).decode('utf8', 'ignore').replace('\\"', '"')
    khop = re.search(r'"galleryImages":(\[\{.*?\}\])', trang)
    return [x['src'] for x in json.loads(khop.group(1))] if khop else []


def xu_ly(dong):
    nhom, ma, ten = dong.split('|')
    tep = KHO / f'{ma}.json'
    if tep.exists():
        return ten, len(json.loads(tep.read_text('utf8'))['images'])
    x = thong_tin(ma)
    anh_goc = [x['filterable']['thumbnail']]
    try:
        anh_goc += bo_anh(x['general']['url_path'])
    except Exception as loi:
        print('không lấy được bộ ảnh', ten, loi)
    anh = []
    for src in list(dict.fromkeys(a for a in anh_goc if a and a != 'no_selection'))[:TOI_DA_ANH]:
        try:
            du_lieu = tai(CDN + src)
        except Exception as loi:
            print('bỏ ảnh', ten, src, loi)
            continue
        ten_anh = f'{ma}-{len(anh)}.goc'
        (KHO / ten_anh).write_bytes(du_lieu)
        anh.append(ten_anh)
    tep.write_text(json.dumps({'cat': nhom, 'id': ma, 'name': ten, 'images': anh, **x}, ensure_ascii=False), 'utf8')
    return ten, len(anh)


if __name__ == '__main__':
    KHO.mkdir(parents=True, exist_ok=True)
    ds = [d.strip() for d in (Path(__file__).parent / 'chon.txt').read_text('utf8').splitlines() if d.strip()]
    loi = 0
    with ThreadPoolExecutor(8) as nhom:
        for viec in [nhom.submit(xu_ly, d) for d in ds]:
            try:
                ten, so = viec.result()
                if so < 2:
                    print(so, 'ảnh', ten)
            except Exception as e:
                loi += 1
                print('LỖI', e)
    print(len(ds), 'sản phẩm, lỗi', loi)
    sys.exit(bool(loi))
