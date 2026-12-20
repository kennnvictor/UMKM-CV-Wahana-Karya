import apiClient, { USE_MOCK_FALLBACK } from './api';
import { MOCK_PRODUCTS, CATEGORIES } from '../data/mockProducts';
import { normalizeProduct, normalizeCategory } from './normalizers';
import { matchesProductSearch } from './searchMatcher';

export const productService = {
  /**
   * Mengambil daftar produk dengan filter, pencarian, dan pengurutan dari API Laravel
   * Endpoint: GET /api/products?search=&category=&sort_by=
   */
  async getProducts({ search = '', category = 'all', sortBy = 'default' } = {}) {
    try {
      const response = await apiClient.get('/v1/products', {
        params: {
          search: search || undefined,
          category: category !== 'all' ? category : undefined,
          sort_by: sortBy !== 'default' ? sortBy : undefined,
        },
      });

      const rawList = Array.isArray(response.data)
        ? response.data
        : response.data?.data || [];

      return {
        success: true,
        data: rawList.map(normalizeProduct).filter(Boolean),
        meta: response.data?.meta || null,
        isMock: false,
      };
    } catch (error) {
      if (USE_MOCK_FALLBACK) {
        let results = [...MOCK_PRODUCTS];

        if (category && category !== 'all') {
          results = results.filter((p) => p.category === category);
        }

        if (search && search.trim() !== '') {
          results = results.filter((p) => matchesProductSearch(p, search));
        }

        if (sortBy === 'price_asc') {
          results.sort((a, b) => a.price - b.price);
        } else if (sortBy === 'price_desc') {
          results.sort((a, b) => b.price - a.price);
        } else if (sortBy === 'name_asc') {
          results.sort((a, b) => a.name.localeCompare(b.name));
        }

        return {
          success: true,
          data: results,
          meta: { total: results.length, source: 'fallback' },
          isMock: true,
        };
      }
      throw new Error(error?.response?.data?.message || 'Gagal memuat daftar produk dari API Laravel.');
    }
  },

  /**
   * Mengambil detail satu produk berdasarkan ID numerik (/v1/products/{id})
   * atau product_code (WK-001..WK-011) secara aman
   */
  async getProductById(id) {
    const cleanId = String(id || '').trim();
    const isNumericId = /^\d+$/.test(cleanId);

    try {
      if (isNumericId) {
        const response = await apiClient.get(`/v1/products/${cleanId}`);
        const rawItem = response.data?.data || response.data;
        const normalized = normalizeProduct(rawItem);

        if (!normalized) {
          throw new Error('Data produk kosong.');
        }

        return { success: true, data: normalized, isMock: false };
      }

      // Endpoint /v1/products/{id} Laravel V1 hanya menerima integer ID -> lookup via daftar produk V1
      const listRes = await this.getProducts();
      const matched = (listRes.data || []).find(
        (p) =>
          String(p.productCode).toLowerCase() === cleanId.toLowerCase() ||
          String(p.id).toLowerCase() === cleanId.toLowerCase()
      );
      if (matched) {
        return { success: true, data: matched, isMock: Boolean(listRes.isMock) };
      }

      const notFoundErr = new Error('Produk tidak ditemukan di katalog.');
      notFoundErr.code = 'NOT_FOUND';
      throw notFoundErr;
    } catch (error) {
      if (error.code === 'NOT_FOUND' && !USE_MOCK_FALLBACK) {
        throw error;
      }

      if (USE_MOCK_FALLBACK) {
        const product = MOCK_PRODUCTS.find(
          (p) =>
            String(p.id) === cleanId ||
            String(p.productCode).toLowerCase() === cleanId.toLowerCase()
        );
        if (product) {
          return { success: true, data: product, isMock: true };
        }
        const notFoundErr = new Error('Produk tidak ditemukan di katalog.');
        notFoundErr.code = 'NOT_FOUND';
        throw notFoundErr;
      }

      if (error?.response?.status === 404) {
        const notFoundErr = new Error('Produk tidak ditemukan di katalog.');
        notFoundErr.code = 'NOT_FOUND';
        throw notFoundErr;
      }

      throw new Error(error?.response?.data?.message || error.message || 'Gagal memuat detail produk dari API Laravel.');
    }
  },

  /**
   * Mengambil daftar kategori dari API Laravel
   * Endpoint: GET /api/categories
   */
  async getCategories() {
    try {
      const response = await apiClient.get('/v1/categories');
      const rawList = Array.isArray(response.data)
        ? response.data
        : response.data?.data || [];

      const normalized = rawList.map(normalizeCategory).filter(Boolean);
      const hasAll = normalized.some((c) => c.id === 'all');
      const finalCategories = hasAll
        ? normalized
        : [{ id: 'all', name: 'Semua Kategori' }, ...normalized];

      return { success: true, data: finalCategories, isMock: false };
    } catch {
      if (USE_MOCK_FALLBACK) {
        return { success: true, data: CATEGORIES, isMock: true };
      }
      throw new Error('Gagal memuat kategori dari API Laravel.');
    }
  },
};

export default productService;
