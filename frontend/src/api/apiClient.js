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

// This project is built with Create React App / CRACO, so Vite's import.meta.env is unavailable.
export const API_BASE_URL = normalizeApiBaseUrl(
  process.env.REACT_APP_API_URL || process.env.REACT_APP_BACKEND_URL
);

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

// Retrieve the token from the active persistence store.
export const getAuthToken = () => (
  localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
);

// Remove expired or revoked credentials from both stores.
export const clearAuthToken = () => {
  localStorage.removeItem('auth_token');
  sessionStorage.removeItem('auth_token');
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
      throw new Error('انتهت صلاحية الجلسة، يرجى تسجيل الدخول مجدداً.');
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
