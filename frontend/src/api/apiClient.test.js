import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
  apiFetch,
  clearAuthToken,
  getAuthToken,
  setAuthToken,
} from './apiClient';

const jsonResponse = (status, payload) => ({
  status,
  ok: status >= 200 && status < 300,
  json: vi.fn().mockResolvedValue(payload),
});

describe('API authentication token handling', () => {
  beforeEach(() => {
    clearAuthToken();
    localStorage.removeItem('app_locale');
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    clearAuthToken();
    localStorage.removeItem('app_locale');
  });

  it('removes a previous persistent token when switching to session-only login', () => {
    setAuthToken('remembered-token', true);

    expect(localStorage.getItem('auth_token')).toBe('remembered-token');
    expect(sessionStorage.getItem('auth_token')).toBeNull();

    setAuthToken('session-token', false);

    expect(localStorage.getItem('auth_token')).toBeNull();
    expect(sessionStorage.getItem('auth_token')).toBe('session-token');
    expect(getAuthToken()).toBe('session-token');
  });

  it('migrates legacy conflicting credentials by preferring the active session token', () => {
    localStorage.setItem('auth_token', 'legacy-stale-token');
    sessionStorage.setItem('auth_token', 'active-session-token');

    expect(getAuthToken()).toBe('active-session-token');
    expect(localStorage.getItem('auth_token')).toBeNull();
    expect(sessionStorage.getItem('auth_token')).toBe('active-session-token');
  });

  it('removes a previous session token when switching to persistent login', () => {
    setAuthToken('session-token', false);
    setAuthToken('remembered-token', true);

    expect(sessionStorage.getItem('auth_token')).toBeNull();
    expect(localStorage.getItem('auth_token')).toBe('remembered-token');
    expect(getAuthToken()).toBe('remembered-token');
  });

  it('does not discard a token after a temporary server error', async () => {
    setAuthToken('still-valid-token', true);
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(
      jsonResponse(503, { message: 'Service temporarily unavailable.' })
    ));

    await expect(apiFetch('/account/profile')).rejects.toMatchObject({
      status: 503,
    });

    expect(getAuthToken()).toBe('still-valid-token');
  });

  it('clears both token stores and reports status 401 after an unauthorized response', async () => {
    setAuthToken('expired-token', true);
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(
      jsonResponse(401, { message: 'Unauthenticated.' })
    ));

    const unauthorizedListener = vi.fn();
    window.addEventListener('auth:unauthorized', unauthorizedListener);

    try {
      await expect(apiFetch('/account/profile')).rejects.toMatchObject({
        status: 401,
      });

      expect(localStorage.getItem('auth_token')).toBeNull();
      expect(sessionStorage.getItem('auth_token')).toBeNull();
      expect(getAuthToken()).toBeNull();
      expect(unauthorizedListener).toHaveBeenCalledTimes(1);
    } finally {
      window.removeEventListener('auth:unauthorized', unauthorizedListener);
    }
  });
});
