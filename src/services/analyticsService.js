import apiClient, { USE_MOCK_FALLBACK } from './api';
import {
  MOCK_DASHBOARD_STATS,
  MOCK_WEEKLY_TRENDS,
  MOCK_ORDERS,
  MOCK_CATEGORY_DISTRIBUTION,
  MOCK_TRENDING_SEARCHES,
} from '../data/mockDashboard';
import { normalizeOrder } from './normalizers';

const CATEGORY_COLORS = ['#2563eb', '#4f46e5', '#059669', '#0891b2', '#d97706', '#64748b'];

export const analyticsService = {
  /**
   * Mengambil data statistik & grafik dashboard analitik dari Laravel API V1
   * Endpoint terproteksi Sanctum Staff: GET /api/v1/analytics/summary
   */
  async getDashboardSummary() {
    try {
      const response = await apiClient.get('/v1/analytics/summary');
      const payload = response.data?.data || response.data;

      const rawOrders = payload.orders || [];
      const rawDistribution = payload.categoryDistribution || payload.category_distribution || [];
      const rawTrends = payload.weeklyTrends || payload.weekly_trends || [];
      const rawSearches = payload.trendingSearches || payload.trending_searches || [];

      const txActual = payload.transaction_analytics?.actual || null;
      const txSimulated = payload.transaction_analytics?.simulated || null;

      return {
        success: true,
        data: {
          stats: {
            totalProducts: payload.stats?.totalProducts ?? payload.stats?.total_products ?? 0,
            activeCategories:
              payload.stats?.activeCategories ?? payload.stats?.active_categories ?? 0,
            totalInquiriesThisMonth:
              payload.stats?.totalInquiriesThisMonth ??
              payload.stats?.total_inquiries_this_month ??
              null,
            totalSearchQueries:
              payload.stats?.totalSearchQueries ?? payload.stats?.total_search_queries ?? 0,
            actualOrdersCount:
              payload.stats?.actualOrdersCount ?? payload.stats?.actual_orders_count ?? 0,
            simulatedOrdersCount:
              payload.stats?.simulatedOrdersCount ?? payload.stats?.simulated_orders_count ?? 0,
            conversionRate: payload.stats?.conversionRate ?? payload.stats?.conversion_rate ?? null,
          },
          orders: rawOrders.map(normalizeOrder).filter(Boolean),
          weeklyTrends: rawTrends.map((t) => ({
            period: t.period,
            dateRange: t.dateRange || t.date_range || '',
            searches: t.searches ?? 0,
            inquiries: t.inquiries ?? 0,
            chatbotSessions: t.chatbotSessions ?? t.chatbot_sessions ?? 0,
          })),
          categoryDistribution: rawDistribution.map((item, idx) => ({
            ...item,
            color: item.color || CATEGORY_COLORS[idx % CATEGORY_COLORS.length],
          })),
          trendingSearches: rawSearches,
          catalogAnalytics: payload.catalog_analytics || null,
          transactionAnalytics:
            txActual || txSimulated
              ? { actual: txActual, simulated: txSimulated }
              : null,
          searchAnalytics: payload.search_analytics || null,
          dataAvailability: payload.data_availability || null,
        },
        isMock: false,
      };
    } catch (error) {
      const httpStatus = error?.response?.status;
      if (httpStatus === 401 || httpStatus === 403) {
        const authErr = new Error(
          error?.response?.data?.message || 'Silakan login sebagai staff untuk melihat data analitik langsung dari Laravel.'
        );
        authErr.code = 'AUTH_REQUIRED';
        throw authErr;
      }

      if (USE_MOCK_FALLBACK) {
        return {
          success: true,
          data: {
            stats: MOCK_DASHBOARD_STATS,
            orders: MOCK_ORDERS,
            weeklyTrends: MOCK_WEEKLY_TRENDS,
            categoryDistribution: MOCK_CATEGORY_DISTRIBUTION,
            trendingSearches: MOCK_TRENDING_SEARCHES,
            catalogAnalytics: null,
            transactionAnalytics: null,
            searchAnalytics: null,
            dataAvailability: null,
          },
          isMock: true,
        };
      }
      throw new Error(error?.response?.data?.message || 'Gagal memuat analitik dashboard dari API Laravel.');
    }
  },

  /**
   * Mengambil daftar pesanan dengan filter data Aktual vs Simulasi
   */
  async getOrders({ filter = 'all' } = {}) {
    try {
      const response = await apiClient.get('/v1/analytics/orders', { params: { filter } });
      const rawOrders = response.data?.data || response.data || [];
      return {
        success: true,
        data: rawOrders.map(normalizeOrder).filter(Boolean),
        isMock: false,
      };
    } catch (error) {
      if (USE_MOCK_FALLBACK) {
        let filtered = [...MOCK_ORDERS];
        if (filter === 'actual') {
          filtered = filtered.filter((o) => !o.isSimulation);
        } else if (filter === 'simulation') {
          filtered = filtered.filter((o) => o.isSimulation);
        }
        return { success: true, data: filtered, isMock: true };
      }
      throw new Error(error?.response?.data?.message || 'Gagal memuat data pesanan.');
    }
  },
};

export default analyticsService;
