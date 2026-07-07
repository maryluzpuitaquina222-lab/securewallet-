import { createContext, useContext, useState, useEffect, useCallback } from 'react';
import apiClient, { setAuthToken } from '../api/client';

const AuthContext = createContext(null);
const REFRESH_KEY = 'sw_refresh_token';

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [accessToken, setAccessToken] = useState(null); // SOLO memoria
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    refreshSession();
  }, []);

  const applySession = (data) => {
    setAccessToken(data.access_token);
    setAuthToken(data.access_token);
    setUser(data.user);
    localStorage.setItem(REFRESH_KEY, data.refresh_token);
  };

  const clearSession = () => {
    setAccessToken(null);
    setAuthToken(null);
    setUser(null);
    localStorage.removeItem(REFRESH_KEY);
  };

  const refreshSession = useCallback(async () => {
    const storedRefresh = localStorage.getItem(REFRESH_KEY);
    if (!storedRefresh) {
      setLoading(false);
      return;
    }
    try {
      const { data } = await apiClient.post('/auth/refresh', {
        refresh_token: storedRefresh,
      });
      applySession(data);
    } catch {
      clearSession();
    } finally {
      setLoading(false);
    }
  }, []);

  const login = async (email, password) => {
    const { data } = await apiClient.post('/auth/login', { email, password });
    if (data.mfa_required) {
      return { requiereMfa: true, mfaTicket: data.mfa_ticket };
    }
    applySession(data);
    return { requiereMfa: false };
  };

  const verifyMfa = async (mfaTicket, totpCode) => {
    const { data } = await apiClient.post('/auth/mfa/verify', {
      mfa_ticket: mfaTicket,
      totp_code: totpCode,
    });
    applySession(data);
  };

  const logout = async () => {
    try {
      await apiClient.post('/auth/logout');
    } finally {
      clearSession();
    }
  };

  return (
    <AuthContext.Provider
      value={{ user, accessToken, loading, login, verifyMfa, logout, refreshSession }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}