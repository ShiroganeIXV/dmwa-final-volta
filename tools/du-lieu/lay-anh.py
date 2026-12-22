import io, json, pathlib, re, sys, time, urllib.parse, urllib.request
from concurrent.futures import ThreadPoolExecutor
from PIL import Image

GOC = pathlib.Path(__file__).resolve().parents[2]
ANH = GOC / "database" / "seed-images"
ANH.mkdir(parents=True, exist_ok=True)
UA = {"User-Agent": "student-catalog-builder/1.0"}


def tai(url):
    for lan in range(5):
        try:
            return urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=40).read()
        except urllib.error.HTTPError as loi:
            if loi.code != 429:
                raise
            time.sleep(3 * (lan + 1))
    raise RuntimeError("bi gioi han " + url)


def hoi(host, **tham_so):
    tham_so.update(action="query", format="json", formatversion=2)
    return json.loads(tai(f"https://{host}/w/api.php?" + urllib.parse.urlencode(tham_so)))["query"]


THAY = {"Arduino Uno": "Arduino Uno 006.jpg", "Google Nest (smart speakers)": "Google Home Mini Verpackung.jpg"}
BO = ["Alienware", "HP Pavilion (computer)", "Framework Laptop 13", "Asus ROG", "IPad Air (4th generation)", "Kindle Paperwhite", "Apple Watch", "Apple Watch Series 7", "Google Home (smart speaker)", "Walkman", "Nikon Z7", "Nintendo Switch", "Nintendo Switch Lite", "Xbox Series X and Series S", "Amazon Fire TV", "Philips Hue", "Ring (company)"]

dong_du_lieu, danh_muc = [], None
for dong in (GOC / "tools/du-lieu/san-pham.txt").read_text(encoding="utf-8").splitlines():
    if dong.startswith("#"):
        danh_muc = dong[1:].split("|")
    elif dong.strip():
        tieu_de, ten, gia, mo_ta = dong.split("|")
        if tieu_de in BO:
            continue
        dong_du_lieu.append(dict(title=tieu_de, name=ten, price=int(gia) * 1000, desc=mo_ta, cat=danh_muc[0]))

anh_theo_ten = {}
for i in range(0, len(dong_du_lieu), 40):
    lo = [d["title"] for d in dong_du_lieu[i:i + 40]]
    kq = hoi("en.wikipedia.org", titles="|".join(lo), prop="pageimages", piprop="name", pilicense="free", pilimit=50, redirects=1)
    doi = {x["from"]: x["to"] for x in kq.get("normalized", []) + kq.get("redirects", [])}
    trang = {p["title"]: p.get("pageimage") for p in kq["pages"]}
    for t in lo:
        dich = t
        while dich in doi:
            dich = doi[dich]
        anh_theo_ten[t] = trang.get(dich)

anh_theo_ten.update(THAY)
tep = sorted({a for a in anh_theo_ten.values() if a})
thong_tin = {}
for i in range(0, len(tep), 40):
    kq = hoi("commons.wikimedia.org", titles="|".join("File:" + t for t in tep[i:i + 40]), prop="imageinfo", iiprop="url|extmetadata", iiurlwidth=960)
    for p in kq["pages"]:
        if p.get("imageinfo"):
            thong_tin[p["title"][5:].replace(" ", "_")] = p["imageinfo"][0]


def xu_ly(d):
    ten_tep = anh_theo_ten.get(d["title"])
    tt = thong_tin.get((ten_tep or "").replace(" ", "_"))
    if not tt:
        return None
    slug = re.sub(r"[^a-z0-9]+", "-", d["title"].lower().replace("α", "alpha-")).strip("-")
    dich = ANH / f"{slug}.webp"
    if not dich.exists():
        anh = Image.open(io.BytesIO(tai(tt["thumburl"]))).convert("RGBA")
        nen = Image.new("RGBA", anh.size, "white")
        nen.alpha_composite(anh)
        nen = nen.convert("RGB")
        nen.thumbnail((900, 900))
        nen.save(dich, "WEBP", quality=80)
    meta = tt.get("extmetadata", {})
    tac_gia = re.sub(r"<[^>]+>|\s+", " ", meta.get("Artist", {}).get("value", "Không rõ")).strip()[:120]
    return dict(d, image=dich.name, credit=re.sub(r"\s+", " ", tac_gia), license=meta.get("LicenseShortName", {}).get("value", ""), source=tt["descriptionurl"])


with ThreadPoolExecutor(3) as nhom:
    ket_qua = [k for k in nhom.map(xu_ly, dong_du_lieu)]
thieu = [d["title"] for d, k in zip(dong_du_lieu, ket_qua) if not k]
ket_qua = [k for k in ket_qua if k]
(GOC / "database/san-pham.json").write_text(json.dumps(ket_qua, ensure_ascii=False, indent=1), encoding="utf-8")
print(len(ket_qua), "co anh; thieu:", thieu)
