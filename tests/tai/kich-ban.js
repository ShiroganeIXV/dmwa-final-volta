import http from 'k6/http';
import { check, sleep } from 'k6';

const GOC = __ENV.GOC || 'http://web';
const DANH_MUC = ['dien-thoai', 'laptop', 'may-tinh-bang', 'dong-ho-thong-minh', 'am-thanh', 'may-anh', 'may-choi-game'];
const TU_KHOA = ['iphone 15', 'galaxy', 'canon', 'thinkpad', 'ipad', 'airpods', 'nikon', 'watch'];
const chon = (ds) => ds[Math.floor(Math.random() * ds.length)];

export const options = {
  vus: Number(__ENV.VUS || 10),
  duration: __ENV.THOI_LUONG || '60s',
  summaryTrendStats: ['avg', 'med', 'p(95)', 'max'],
  discardResponseBodies: true,
};

const HANH_DONG = [
  [15, 'trang-chu', () => '/'],
  [20, 'danh-sach', () => `/san-pham?trang=${1 + Math.floor(Math.random() * 20)}`],
  [20, 'danh-muc', () => `/san-pham?danh-muc=${chon(DANH_MUC)}&sap-xep=gia-tang`],
  [15, 'tim-kiem', () => `/san-pham?q=${encodeURIComponent(chon(TU_KHOA))}`],
  [10, 'khoang-gia', () => `/san-pham?gia-tu=5000000&gia-den=${10 + Math.floor(Math.random() * 20)}000000&sap-xep=gia-giam`],
  [20, 'chi-tiet', () => `/san-pham/tai-${200 + Math.floor(Math.random() * 300)}`],
];

export default function () {
  let diem = Math.random() * 100;
  const [, ten, tao] = HANH_DONG.find(([trongSo]) => { diem -= trongSo; return diem < 0; }) || HANH_DONG[0];
  const tra = http.get(GOC + tao(), { headers: { 'Accept-Encoding': 'gzip' }, tags: { name: ten }, timeout: '30s' });
  check(tra, { 'mã 200': (r) => r.status === 200 });
  sleep(0.2);
}

export function handleSummary(data) {
  const m = data.metrics;
  const g = (ten, khoa) => (m[ten] && m[ten].values[khoa]) || 0;
  return {
    stdout: JSON.stringify({
      vus: Number(__ENV.VUS), so_yeu_cau: g('http_reqs', 'count'), yeu_cau_giay: g('http_reqs', 'rate'),
      tb_ms: g('http_req_duration', 'avg'), trung_vi_ms: g('http_req_duration', 'med'), p95_ms: g('http_req_duration', 'p(95)'), max_ms: g('http_req_duration', 'max'),
      ty_le_loi: g('http_req_failed', 'rate'), mb_nhan: g('data_received', 'count') / 1048576,
    }) + '\n',
  };
}
