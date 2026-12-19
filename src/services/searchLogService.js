import apiClient, { USE_MOCK_FALLBACK } from './api';
import { MOCK_SEARCH_LOGS } from '../data/mockSearchLogs';
import { normalizeSearchLog } from './normalizers';

export const searchLogService = {
  /**
   * Mencatat aktivitas pencarian pengguna (Search Logs) ke Backend Laravel V1
   * Endpoint: POST /api/v1/analytics/search-logs
   */
  async recordSearch({ query, categoryFilter = 'all', resultsCount = 0 }) {
    if (!query || query.trim() === '') return { logged: false };

    try {
      await apiClient.post('/v1/analytics/search-logs', {
        query: query.trim(),
        category_filter: categoryFilter,
        results_count: resultsCount,
        timestamp: new Date().toISOString(),
      });
      return { logged: true, isMock: false };
    } catch {
      if (USE_MOCK_FALLBACK) {
        return { logged: true, isMock: true };
      }
      return { logged: false };
    }
  },

  /**
   * Mengambil daftar riwayat search logs dari API Laravel V1 (Terproteksi Staff)
   * Endpoint: GET /api/v1/analytics/search-logs
   */
  async getSearchLogs() {
    try {
      const response = await apiClient.get('/v1/analytics/search-logs');
      const rawLogs = Array.isArray(response.data)
        ? response.data
        : response.data?.data || [];

      return {
        success: true,
        data: rawLogs.map(normalizeSearchLog).filter(Boolean),
        isMock: false,
      };
    } catch (error) {
      const httpStatus = error?.response?.status;
      if (httpStatus === 401 || httpStatus === 403) {
        const authErr = new Error('Autentikasi staff dibutuhkan untuk mengakses log pencarian.');
        authErr.code = 'AUTH_REQUIRED';
        throw authErr;
      }

      if (USE_MOCK_FALLBACK) {
        return { success: true, data: MOCK_SEARCH_LOGS, isMock: true };
      }
      throw new Error(error?.response?.data?.message || 'Gagal memuat riwayat search logs.');
    }
  },
};

export default searchLogService;
