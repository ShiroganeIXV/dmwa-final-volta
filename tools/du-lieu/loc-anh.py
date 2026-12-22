import json
import sys
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

import cv2
import numpy as np

GOC = Path(__file__).resolve().parents[2]
KHO = GOC / 'var' / 'thu-thap'
RA = GOC / 'var' / 'anh-loc'


def doc(tep):
    anh = cv2.imdecode(np.frombuffer(tep.read_bytes(), np.uint8), cv2.IMREAD_UNCHANGED)
    if anh is None:
        return None
    if anh.ndim == 2:
        anh = cv2.cvtColor(anh, cv2.COLOR_GRAY2BGR)
    if anh.shape[2] == 4:
        alpha = anh[:, :, 3:].astype(np.float32) / 255
        mau = (anh[:, :, :3] * alpha + 255 * (1 - alpha)).astype(np.uint8)
        trong = anh[:, :, 3] > 24
        if (anh[:, :, 3] < 16).mean() > 0.05:
            return mau, trong
        anh = mau
    return anh, (255 - anh.min(axis=2)) > 9


def tach(tep, giu_het):
    ket_qua = doc(tep)
    if ket_qua is None:
        return None
    anh, mat_na = ket_qua
    vien = np.concatenate([mat_na[:4].ravel(), mat_na[-4:].ravel(), mat_na[:, :4].ravel(), mat_na[:, -4:].ravel()])
    if vien.mean() > 0.12:
        return None
    canh = max(anh.shape[:2])
    noi = cv2.morphologyEx(mat_na.astype(np.uint8), cv2.MORPH_CLOSE, np.ones((max(3, canh // 90),) * 2, np.uint8))
    so, nhan, bang, _ = cv2.connectedComponentsWithStats(noi, connectivity=8)
    if so < 2:
        return None
    dien_tich = bang[1:, 4]
    lon = int(dien_tich.argmax()) + 1
    ty_le = float(dien_tich.max() / dien_tich.sum())
    vun = int((dien_tich > canh * canh * 0.00004).sum()) - 1
    if giu_het:
        khoi = noi > 0
    else:
        khoi = nhan == lon
        khoi = cv2.dilate(khoi.astype(np.uint8), np.ones((5, 5), np.uint8)) > 0
        x0, y0, rong, cao = bang[lon][:4]
        for i in range(1, so):
            x, y, r, c, s = bang[i]
            if x >= x0 and y >= y0 and x + r <= x0 + rong and y + c <= y0 + cao:
                khoi |= nhan == i
    sach = np.where(khoi[:, :, None], anh, 255).astype(np.uint8)
    ys, xs = np.where(khoi)
    sach = sach[ys.min():ys.max() + 1, xs.min():xs.max() + 1]
    cao, rong = sach.shape[:2]
    le = round(max(cao, rong) * 1.04)
    khung = np.full((le, le, 3), 255, np.uint8)
    khung[(le - cao) // 2:(le - cao) // 2 + cao, (le - rong) // 2:(le - rong) // 2 + rong] = sach
    if le > 900:
        khung = cv2.resize(khung, (900, 900), interpolation=cv2.INTER_AREA)
    return khung, ty_le, vun, max(cao, rong)


def mot(tep):
    x = json.loads(tep.read_text('utf8'))
    dat = []
    for i, ten in enumerate(x['images']):
        kq = tach(KHO / ten, False)
        if kq is None or kq[3] < 300:
            continue
        khung, ty_le, vun, _ = kq
        if i and (ty_le < 0.93 or vun > 6):
            continue
        dich = RA / f"{x['id']}-{i}.webp"
        cv2.imwrite(str(dich), khung, [cv2.IMWRITE_WEBP_QUALITY, 86])
        dat.append(i)
    return x['id'], dat


if __name__ == '__main__':
    RA.mkdir(parents=True, exist_ok=True)
    with ProcessPoolExecutor(6) as nhom:
        kq = dict(nhom.map(mot, sorted(KHO.glob('*.json'))))
    (RA / 'dat.json').write_text(json.dumps(kq), 'utf8')
    print(len(kq), sum(map(len, kq.values())))
    sys.exit(0)
