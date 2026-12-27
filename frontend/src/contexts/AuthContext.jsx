import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { authService } from '../services/api';
import { getAuthToken, clearAuthToken } from '../api/apiClient';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [isLoading, setIsLoading] = useState(true);

  const fetchUserProfile = useCallback(async () => {
    try {
      const response = await authService.getProfile();
      const userData = response.data || response;
      setUser(userData);
      setIsAuthenticated(true);
    } catch (error) {
      clearAuthToken();
      setIsAuthenticated(false);
      setUser(null);
    }
  }, []);

  useEffect(() => {
    const initAuth = async () => {
      const token = getAuthToken();
      if (token && token !== 'undefined') {
        await fetchUserProfile();
      } else {
        clearAuthToken();
      }
      // 🚀 إبقاء الشاشة السينمائية لثانية إضافية لإمتاع العين
      setTimeout(() => setIsLoading(false), 1200);
    };

    initAuth();

    const handleUnauthorized = () => { setIsAuthenticated(false); setUser(null); };
    const handleStorageChange = (e) => { if (e.key === 'auth_token' && !e.newValue) handleUnauthorized(); };

    window.addEventListener('auth:unauthorized', handleUnauthorized);
    window.addEventListener('storage', handleStorageChange);

    return () => {
      window.removeEventListener('auth:unauthorized', handleUnauthorized);
      window.removeEventListener('storage', handleStorageChange);
    };
  }, [fetchUserProfile]);

  const login = async (creds, rememberMe = true) => {
    const response = await authService.login(creds);
    const token = response.data?.token || response.token;
    if (token) {
      rememberMe ? localStorage.setItem('auth_token', token) : sessionStorage.setItem('auth_token', token);
      await fetchUserProfile();
    }
    return response;
  };

  const register = async (payload) => {
    const response = await authService.register(payload);
    const token = response.data?.token || response.token;
    if (token) { localStorage.setItem('auth_token', token); await fetchUserProfile(); }
    return response;
  };

  const logout = async () => {
    try { await authService.logout(); } catch (err) {}
    finally { clearAuthToken(); setUser(null); setIsAuthenticated(false); }
  };

  return (
    <AuthContext.Provider value={{ user, isAuthenticated, isLoading, login, register, logout, fetchUserProfile }}>
      {!isLoading ? children : (
        /* 🚀 The Cinematic Splash Screen */
        <div className="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#F5F0E8] font-sans overflow-hidden">
          <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] mix-blend-overlay"></div>

          {/* Glowing Monogram */}
          <div className="w-28 h-28 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-5xl shadow-2xl loader-monogram mb-14 relative z-10">
            K
          </div>

          {/* The Golden Thread */}
          <div className="w-64 h-[2px] rounded-full loader-thread overflow-hidden shadow-inner relative z-10"></div>

          {/* Elegant Typography */}
          <span className="text-[11px] font-bold text-kandura-brownDark tracking-[0.5em] uppercase mt-10 opacity-70 relative z-10">
            Kandura Atelier
          </span>
        </div>
      )}
    </AuthContext.Provider>
  );
};

export const useAuth = () => useContext(AuthContext);
