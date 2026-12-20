import { MOCK_PRODUCTS } from '../data/mockProducts.js';

/**
 * Normalizers untuk menyamakan struktur JSON dari Backend Laravel
 * (mendukung snake_case standar Eloquent/API Resource Laravel V1 maupun camelCase)
 */

const SPEC_LABEL_MAP = {
  prosesor: 'Prosesor',
  ram: 'RAM',
  penyimpanan: 'Penyimpanan',
  os: 'Sistem Operasi',
  sistem_operasi: 'Sistem Operasi',
  layar: 'Layar',
  garansi: 'Garansi',
  fitur: 'Fitur',
  jenis: 'Jenis Perangkat',
  grafis: 'Grafis / GPU',
  software: 'Software',
  ketahanan: 'Ketahanan',
  warna: 'Warna',
  engsel: 'Engsel',
  konektivitas: 'Konektivitas',
  dimensi_berat: 'Dimensi & Berat',
  adf: 'Kapasitas ADF',
  fax: 'Faks',
  daya: 'Konsumsi Daya',
  panel: 'Panel Kontrol',
  tinta: 'Kapasitas Tinta',
  kertas: 'Kapasitas Kertas',
  pemindai: 'Pemindai / Scanner',
  teknologi: 'Teknologi Cetak',
  cetak_2_sisi: 'Cetak 2 Sisi (Duplex)',
  cetak_mobile: 'Cetak Mobile',
  resolusi_cetak: 'Resolusi Cetak',
  kecepatan_cetak: 'Kecepatan Cetak',
  resolusi_video: 'Resolusi Video',
  bidang_pandang: 'Bidang Pandang',
  pan_tilt: 'Pan & Tilt',
  zoom: 'Zoom Optik',
  fokus: 'Sistem Fokus',
  audio: 'Audio & Mikrofon',
  kapasitas: 'Kapasitas Ruangan',
  aplikasi: 'Kompatibilitas Aplikasi',
  os_didukung: 'OS Didukung',
  isi_kemasan: 'Isi Kemasan',
};

function formatSpecLabel(rawKey) {
  const key = String(rawKey || '').trim();
  const mapped = SPEC_LABEL_MAP[key.toLowerCase()];
  if (mapped) return mapped;
  if (!key.includes('_')) return key;
  return key
    .split('_')
    .filter(Boolean)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(' ');
}

function normalizeSpecifications(rawSpecs) {
  if (!rawSpecs || typeof rawSpecs !== 'object') return {};
  return Object.entries(rawSpecs).reduce((acc, [key, value]) => {
    if (value === null || value === undefined || value === '') return acc;
    acc[formatSpecLabel(key)] = value;
    return acc;
  }, {});
}

export function formatRupiah(amount) {
  if (typeof amount === 'string' && amount.includes('Rp')) return amount;
  const numeric = Number(amount) || 0;
  return `Rp ${numeric.toLocaleString('id-ID')}`;
}

function inferStatusType(stockStatus, stockNum, availabilityStatus = '', listingStatus = '') {
  const avail = String(availabilityStatus || '').toLowerCase();
  const list = String(listingStatus || '').toLowerCase();
  if (avail === 'rejected' || list.includes('ditolak')) return 'rejected';
  if (avail === 'discontinued') return 'discontinued';
  if (avail === 'on_request' || list.includes('turun')) return 'unlisted';
  if (avail === 'listed' || list === 'tayang') return 'active';

  const s = String(stockStatus || '').toLowerCase();
  if (s.includes('kurasi ditolak')) return 'rejected';
  if (s.includes('tidak diproduksi')) return 'discontinued';
  if (s.includes('tidak tayang') || s.includes('turun tayang')) return 'unlisted';
  if (s === 'tayang' || s.includes('ready')) return 'active';
  return stockNum > 0 ? 'active' : 'unlisted';
}

export function getProductStatusStyle(product) {
  const type =
    product?.statusType ||
    inferStatusType(
      product?.stockStatus,
      product?.stock,
      product?.availabilityStatus,
      product?.listingStatus
    );
  switch (type) {
    case 'active':
      return {
        dotClass: 'bg-emerald-400 animate-pulse',
        pillClass: 'bg-emerald-950/85 text-emerald-200 border-emerald-500/40',
        badgeClass: 'bg-emerald-100/90 text-emerald-900 border-emerald-300',
        shortLabel: 'Tayang',
      };
    case 'unlisted':
      return {
        dotClass: 'bg-amber-400',
        pillClass: 'bg-amber-950/85 text-amber-200 border-amber-500/40',
        badgeClass: 'bg-amber-100/90 text-amber-900 border-amber-300',
        shortLabel: 'Turun Tayang • Cek PIC',
      };
    case 'discontinued':
    case 'rejected':
    default:
      return {
        dotClass: 'bg-rose-400',
        pillClass: 'bg-slate-950/85 text-rose-200 border-rose-500/40',
        badgeClass: 'bg-rose-100/90 text-rose-900 border-rose-300',
        shortLabel: type === 'rejected' ? 'Kurasi Ditolak' : 'Tidak Diproduksi',
      };
  }
}

export function normalizeProduct(raw) {
  if (!raw) return null;

  const rawCategorySlug =
    typeof raw.category === 'object' && raw.category !== null
      ? raw.category.slug || raw.category.id || 'all'
      : raw.category || raw.category_slug || 'laptop';

  // Map Video Conference & Lensa Kamera ke kategori 'accessories'
  const normalizedSlugLower = String(rawCategorySlug).toLowerCase().trim();
  const categorySlug = [
    'video_conference',
    'video-conference',
    'camera',
    'camera_lens',
    'lensa_kamera',
  ].includes(normalizedSlugLower)
    ? 'accessories'
    : rawCategorySlug;

  const categoryName =
    categorySlug === 'accessories' && categorySlug !== rawCategorySlug
      ? 'Aksesoris & Periferal'
      : raw.categoryName ||
        raw.category_name ||
        (typeof raw.category === 'object' && raw.category !== null ? raw.category.name : null) ||
        'Perangkat IT';

  const priceNum = Number(raw.price) || 0;
  const stockNum = Number(raw.stock ?? 0);

  let specs = raw.specifications || raw.specs || {};
  if (typeof specs === 'string') {
    try {
      specs = JSON.parse(specs);
    } catch {
      specs = {};
    }
  }

  let features = raw.features || [];
  if (typeof features === 'string') {
    try {
      features = JSON.parse(features);
    } catch {
      features = [];
    }
  }

  let tags = raw.tags || [];
  if (typeof tags === 'string') {
    tags = tags
      .split(',')
      .map((t) => t.trim())
      .filter(Boolean);
  }

  const productCode =
    raw.productCode ||
    raw.product_code ||
    raw.sku ||
    (Number.isInteger(Number(raw.id))
      ? `WK-${String(raw.id).padStart(3, '0')}`
      : `WK-${raw.id}`);

  const fallbackMeta = MOCK_PRODUCTS.find(
    (p) => String(p.productCode).toLowerCase() === String(productCode).toLowerCase()
  );

  const availabilityStatus = raw.availabilityStatus || raw.availability_status || null;
  const listingStatus = raw.listingStatus || raw.listing_status || null;
  const stockStatus =
    raw.stockStatus ||
    raw.stock_status ||
    listingStatus ||
    fallbackMeta?.stockStatus ||
    (stockNum > 0 ? 'Tayang' : 'Tidak Tayang (Cek PIC)');

  const normalizedSpecs = normalizeSpecifications(specs);
  const finalSpecs =
    Object.keys(normalizedSpecs).length > 0
      ? normalizedSpecs
      : fallbackMeta?.specifications || {};

  const finalFeatures =
    Array.isArray(features) && features.length > 0
      ? features
      : fallbackMeta?.features || [];

  const finalTags =
    Array.isArray(tags) && tags.length > 0 ? tags : fallbackMeta?.tags || [];

  const fallbackDescription =
    raw.description || raw.shortDesc || raw.short_desc || fallbackMeta?.description || '';
  const fallbackShortDesc =
    raw.shortDesc ||
    raw.short_desc ||
    raw.description?.slice(0, 120) ||
    fallbackMeta?.shortDesc ||
    '';

  return {
    id: raw.id,
    productCode,
    name: raw.name || fallbackMeta?.name || 'Produk Tanpa Nama',
    category: categorySlug,
    categoryName,
    brand: raw.brand || fallbackMeta?.brand || 'Resmi',
    tipe: raw.tipe || fallbackMeta?.tipe || categoryName,
    model: raw.model || fallbackMeta?.model || '',
    sku: raw.sku || raw.product_code || fallbackMeta?.sku || productCode,
    price: priceNum,
    priceFormatted: raw.priceFormatted || raw.price_formatted || formatRupiah(priceNum),
    tax: raw.tax || fallbackMeta?.tax || 'PPN 12%',
    stock: stockNum,
    stockStatus,
    availabilityStatus,
    listingStatus,
    requiresConfirmation: Boolean(raw.requiresConfirmation ?? raw.requires_confirmation),
    statusType:
      raw.statusType ||
      raw.status_type ||
      inferStatusType(stockStatus, stockNum, availabilityStatus, listingStatus),
    statusNote: raw.statusNote || raw.status_note || fallbackMeta?.statusNote || null,
    tkdnStatus: raw.tkdnStatus || raw.tkdn_status || fallbackMeta?.tkdnStatus || null,
    image:
      raw.image ||
      raw.image_url ||
      fallbackMeta?.image ||
      'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=800&q=80',
    shortDesc: fallbackShortDesc,
    description: fallbackDescription,
    specifications: finalSpecs,
    features: finalFeatures,
    tags: finalTags,
  };
}

export function normalizeCategory(raw) {
  if (!raw) return null;
  return {
    id: raw.slug || raw.id,
    name: raw.name,
    count: raw.products_count ?? raw.count,
  };
}

export function normalizeOrder(raw) {
  if (!raw) return null;
  const isSim = Boolean(raw.isSimulation ?? raw.is_simulation);
  return {
    id: raw.id,
    orderNumber: raw.orderNumber || raw.order_number,
    clientName: raw.clientName || raw.client_name,
    clientType: raw.clientType || raw.client_type || 'Klien Umum',
    orderDate: raw.orderDate || raw.order_date,
    itemSummary: raw.itemSummary || raw.item_summary,
    totalAmount: Number(raw.totalAmount ?? raw.total_amount ?? 0),
    status: raw.status || 'Diproses',
    isSimulation: isSim,
    label: raw.label || (isSim ? 'Data Simulasi (Sintetis)' : 'Data Riwayat Aktual'),
  };
}

export function normalizeSearchLog(raw) {
  if (!raw) return null;
  return {
    id: raw.id,
    query: raw.query,
    categoryFilter: raw.categoryFilter || raw.category_filter || 'all',
    resultsCount: Number(raw.resultsCount ?? raw.results_count ?? 0),
    ipAddress: raw.ipAddress || raw.ip_address || '-',
    device: raw.device || 'Web Browser',
    timestamp: raw.timestamp || raw.created_at || '-',
    convertedToInquiry: Boolean(raw.convertedToInquiry ?? raw.converted_to_inquiry),
  };
}
