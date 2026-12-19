import apiClient, { STAFF_TOKEN_KEY, STAFF_USER_KEY } from './api';

export const authService = {
  getStoredAuth() {
    try {
      const token = sessionStorage.getItem(STAFF_TOKEN_KEY);
      const userRaw = sessionStorage.getItem(STAFF_USER_KEY);
      return {
        token: token || null,
        user: userRaw ? JSON.parse(userRaw) : null,
      };
    } catch {
      return { token: null, user: null };
    }
  },

  clearStoredAuth() {
    try {
      sessionStorage.removeItem(STAFF_TOKEN_KEY);
      sessionStorage.removeItem(STAFF_USER_KEY);
    } catch {
      // Ignore storage errors
    }
  },

  async login({ email, password }) {
    const response = await apiClient.post('/v1/auth/login', { email, password });
    const payload = response.data?.data || response.data;
    const token = payload?.access_token;
    const user = payload?.user || null;

    if (!token) {
      throw new Error('Token autentikasi tidak diterima dari server Laravel.');
    }

    try {
      sessionStorage.setItem(STAFF_TOKEN_KEY, token);
      if (user) {
        sessionStorage.setItem(STAFF_USER_KEY, JSON.stringify(user));
      }
    } catch {
      // Ignore storage errors
    }

    return { token, user };
  },

  async getMe() {
    const response = await apiClient.get('/v1/auth/me');
    return response.data?.data || response.data;
  },

  async logout() {
    try {
      await apiClient.post('/v1/auth/logout');
    } catch {
      // Tetap bersihkan token lokal walaupun request logout gagal
    } finally {
      this.clearStoredAuth();
    }
  },
};

export default authService;
