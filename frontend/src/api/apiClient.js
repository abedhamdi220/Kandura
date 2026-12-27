const FALLBACK_API_BASE_URL = 'http://localhost:8000/api/v1';

const normalizeApiBaseUrl = (configuredUrl) => {
  const trimmedUrl = String(configuredUrl || FALLBACK_API_BASE_URL).trim().replace(/\/+$/, '');

  try {
    const parsedUrl = new URL(trimmedUrl);
    let path = parsedUrl.pathname.replace(/\/+$/, '');

    if (path.endsWith('/api')) {
      path = `${path}/v1`;
    } else if (!path.endsWith('/api/v1')) {
      path = `${path}/api/v1`;
    }

    parsedUrl.pathname = path;
    parsedUrl.search = '';
    parsedUrl.hash = '';
    return parsedUrl.toString().replace(/\/+$/, '');
  } catch (error) {
    return FALLBACK_API_BASE_URL;
  }
};

// Vite exposes only explicitly prefixed VITE_* variables to browser code.
export const API_BASE_URL = normalizeApiBaseUrl(
  import.meta.env.VITE_API_URL || import.meta.env.VITE_BACKEND_URL
);

const isUsableToken = (token) => (
  typeof token === 'string'
  && token.trim() !== ''
  && token !== 'undefined'
  && token !== 'null'
);

// Retrieve the active token, ignoring stale stringified null/undefined values.
export const getAuthToken = () => {
  const sessionToken = sessionStorage.getItem('auth_token');

  // Older frontend releases could leave a stale persistent token beside a
  // newer session-only token. Prefer the tab's active session and remove
  // the conflicting legacy token so it cannot reappear after the tab closes.
  if (isUsableToken(sessionToken)) {
    localStorage.removeItem('auth_token');
    return sessionToken;
  }

  const persistentToken = localStorage.getItem('auth_token');
  return isUsableToken(persistentToken) ? persistentToken : null;
};

// Remove credentials from both persistence stores.
export const clearAuthToken = () => {
  localStorage.removeItem('auth_token');
  sessionStorage.removeItem('auth_token');
};

// A successful login must replace any previous credential in both stores.
export const setAuthToken = (token, rememberMe = true) => {
  clearAuthToken();

  if (!isUsableToken(token)) {
    return;
  }

  const storage = rememberMe ? localStorage : sessionStorage;
  storage.setItem('auth_token', token.trim());
};

export const normalizeValidationErrors = (errors) => {
  if (Array.isArray(errors)) {
    return errors.reduce((normalized, item) => {
      if (item && typeof item.field === 'string' && item.field.trim()) {
        const message = item.error || 'Invalid value';
        normalized[item.field] = Array.isArray(message) ? message : [String(message)];
      }
      return normalized;
    }, {});
  }

  if (errors && typeof errors === 'object') {
    return Object.entries(errors).reduce((normalized, [field, messages]) => {
      normalized[field] = Array.isArray(messages) ? messages : [String(messages)];
      return normalized;
    }, {});
  }

  return {};
};

export const apiFetch = async (endpoint, options = {}) => {
  const token = getAuthToken();
  const isFormData = options.body instanceof FormData;
  const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'Accept-Language': localStorage.getItem('app_locale') || 'ar',
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...options.headers,
  };

  // Let the browser generate the multipart boundary for FormData requests.
  if (!isFormData && options.body != null && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }

  try {
    const response = await fetch(`${API_BASE_URL}${endpoint}`, { ...options, headers });

    if (response.status === 401) {
      clearAuthToken();
      window.dispatchEvent(new Event('auth:unauthorized'));

      const unauthorizedError = new Error('انتهت صلاحية الجلسة، يرجى تسجيل الدخول مجدداً.');
      unauthorizedError.status = 401;
      throw unauthorizedError;
    }

    const data = await response.json().catch(() => ({}));

    if (response.status === 422) {
      const validationError = new Error(data.message || 'يرجى التحقق من البيانات المدخلة.');
      validationError.status = 422;
      validationError.errors = normalizeValidationErrors(data.errors);
      throw validationError;
    }

    if (!response.ok) {
      const requestError = new Error(data.message || data.error || 'حدث خطأ في الاتصال بالخادم.');
      requestError.status = response.status;
      throw requestError;
    }

    return data;
  } catch (error) {
    if (error.name === 'TypeError' && error.message === 'Failed to fetch') {
      throw new Error('تعذر الاتصال بالخادم. يرجى التحقق من اتصالك بالإنترنت.');
    }
    throw error;
  }
};
