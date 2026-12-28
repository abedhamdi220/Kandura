import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { authService } from '../services/api';
import { getAuthToken, clearAuthToken, setAuthToken } from '../api/apiClient';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [authVerificationError, setAuthVerificationError] = useState(false);
  const [isLoading, setIsLoading] = useState(true);

  const fetchUserProfile = useCallback(async () => {
    try {
      const response = await authService.getProfile();
      const userData = response.data || response;
      setUser(userData);
      setIsAuthenticated(true);
      setAuthVerificationError(false);
      return userData;
    } catch (error) {
      // Only an authentication failure proves that the stored credential is
      // invalid. Network errors and server failures must not destroy a session.
      if (error?.status === 401) {
        clearAuthToken();
        setIsAuthenticated(false);
        setUser(null);
        setAuthVerificationError(false);
      }

      throw error;
    }
  }, []);

  useEffect(() => {
    let isActive = true;

    const initAuth = async () => {
      const token = getAuthToken();

      if (token) {
        try {
          await fetchUserProfile();
        } catch (error) {
          // Keep the credential after temporary network/5xx failures, but do
          // not treat an unverified session as authenticated. Protected routes
          // can offer a retry instead of redirecting the customer to login.
          if (error?.status !== 401 && isActive) {
            setAuthVerificationError(true);
          }
        }
      } else {
        clearAuthToken();
      }

      if (isActive) {
        // Keep the existing branded loading transition.
        setTimeout(() => {
          if (isActive) setIsLoading(false);
        }, 1200);
      }
    };

    initAuth();

    const handleUnauthorized = () => {
      setIsAuthenticated(false);
      setAuthVerificationError(false);
      setUser(null);
    };

    const handleStorageChange = (event) => {
      if (event.key === 'auth_token' && !event.newValue && !sessionStorage.getItem('auth_token')) {
        handleUnauthorized();
      }
    };

    window.addEventListener('auth:unauthorized', handleUnauthorized);
    window.addEventListener('storage', handleStorageChange);

    return () => {
      isActive = false;
      window.removeEventListener('auth:unauthorized', handleUnauthorized);
      window.removeEventListener('storage', handleStorageChange);
    };
  }, [fetchUserProfile]);

  const login = async (credentials, rememberMe = true) => {
    const response = await authService.login(credentials);
    const token = response.data?.token || response.token;

    if (!token) {
      throw new Error('لم يُرجع الخادم رمز مصادقة صالحاً.');
    }

    setUser(null);
    setIsAuthenticated(false);
    setAuthToken(token, rememberMe);
    await fetchUserProfile();

    return response;
  };

  const register = async (payload) => {
    const response = await authService.register(payload);
    const token = response.data?.token || response.token;

    if (!token) {
      throw new Error('لم يُرجع الخادم رمز مصادقة صالحاً.');
    }

    setUser(null);
    setIsAuthenticated(false);
    setAuthToken(token, true);
    await fetchUserProfile();

    return response;
  };

  const logout = async () => {
    try {
      await authService.logout();
    } catch (error) {
      // Local credentials must still be removed when the API is unavailable.
    } finally {
      clearAuthToken();
      setUser(null);
      setIsAuthenticated(false);
      setAuthVerificationError(false);
    }
  };

  return (
    <AuthContext.Provider value={{ user, isAuthenticated, authVerificationError, isLoading, login, register, logout, fetchUserProfile }}>
      {!isLoading ? children : (
        /* The existing branded loading screen */
        <div className="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#F5F0E8] font-sans overflow-hidden">
          <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] mix-blend-overlay"></div>
          <div className="w-28 h-28 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-5xl shadow-2xl loader-monogram mb-14 relative z-10">
            K
          </div>
          <div className="w-64 h-[2px] rounded-full loader-thread overflow-hidden shadow-inner relative z-10"></div>
          <span className="text-[11px] font-bold text-kandura-brownDark tracking-[0.5em] uppercase mt-10 opacity-70 relative z-10">
            Kandura Atelier
          </span>
        </div>
      )}
    </AuthContext.Provider>
  );
};

export const useAuth = () => useContext(AuthContext);
