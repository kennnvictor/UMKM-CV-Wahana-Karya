import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api';
const USE_MOCK_FALLBACK = import.meta.env.VITE_USE_MOCK_FALLBACK !== 'false';
export const STAFF_TOKEN_KEY = 'catalog_iq_staff_token';
export const STAFF_USER_KEY = 'catalog_iq_staff_user';

export const apiClient = axios.create({
  baseURL: API_BASE_URL,
  timeout: 7000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Interceptor request untuk melampirkan Bearer token Sanctum staf bila tersedia
apiClient.interceptors.request.use((config) => {
  try {
    const token = sessionStorage.getItem(STAFF_TOKEN_KEY);
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
  } catch {
    // Abaikan jika sessionStorage tidak tersedia
  }
  return config;
});

// Interceptor response untuk menangani koneksi backend
apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.code === 'ERR_NETWORK' || error.message.includes('Network Error')) {
      console.info(
        `[Catalog IQ] Backend Laravel di ${API_BASE_URL} belum tersambung. Mengaktifkan fallback data frontend.`
      );
    }
    return Promise.reject(error);
  }
);

/**
 * Cek status kesehatan koneksi ke Backend Laravel (V1 / legacy)
 */
export async function checkBackendConnection() {
  try {
    const res = await apiClient.get('/v1/health', { timeout: 3000 });
    return { connected: true, data: res.data };
  } catch {
    try {
      const res = await apiClient.get('/health', { timeout: 3000 });
      return { connected: true, data: res.data };
    } catch {
      return { connected: false, message: 'Backend Laravel belum berjalan di ' + API_BASE_URL };
    }
  }
}

export { API_BASE_URL, USE_MOCK_FALLBACK };
export default apiClient;
