import { apiFetch } from '../api/apiClient';

export const authService = {
  login: (credentials) => apiFetch('/auth/login', { method: 'POST', body: JSON.stringify(credentials) }),
  register: (userData) => apiFetch('/auth/register', { method: 'POST', body: JSON.stringify(userData) }),
  logout: () => apiFetch('/auth/logout', { method: 'POST' }),
  getProfile: () => apiFetch('/account/profile', { method: 'GET' }),
};

export const cityService = {
  getCities: () => apiFetch('/general/cities', { method: 'GET' }),
};

export const sizeService = {
  getSizes: () => apiFetch('/general/sizes', { method: 'GET' }),
};

export const checkoutService = {
  getConfig: () => apiFetch('/general/checkout-config', { method: 'GET' }),
};

export const profileService = {
  updateProfile: (data) => {
    const formData = new FormData();

    // لارافيل يفضل POST مع _method=PUT عند وجود ملفات (Images)
    formData.append('_method', 'PUT');

    // إرسال الاسم للغتين برمجياً (نسيان أمر الترجمة من واجهة المستخدم)
    if (data.name) {
      formData.append('name[ar]', data.name);
      formData.append('name[en]', data.name);
    }

    if (data.phone) formData.append('phone', data.phone);
    if (data.password) formData.append('password', data.password);

    // معالجة صورة الملف الشخصي
    if (data.profile_image instanceof File) {
      formData.append('profile_image', data.profile_image);
    } else if (data.profile_image === null) {
      // إرسال قيمة فارغة ليلتقطها الكنترولر عبر دالة empty() ويحذفها
      formData.append('profile_image', '');
    }

    return apiFetch('/account/profile', {
      method: 'POST',
      body: formData
    });
  }
};

export const addressService = {
  getAddresses: () => apiFetch('/account/addresses', { method: 'GET' }),
  createAddress: (data) => apiFetch('/account/addresses', { method: 'POST', body: JSON.stringify(data) }),
  updateAddress: (id, data) => apiFetch(`/account/addresses/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
  deleteAddress: (id) => apiFetch(`/account/addresses/${id}`, { method: 'DELETE' }),
};

// --- Helper function لبناء الرابط مع الـ Query Params بشكل نظيف ---
const buildUrl = (endpoint, params = {}) => {
  const query = new URLSearchParams(params).toString();
  return query ? `${endpoint}?${query}` : endpoint;
};

export const designService = {
  getOptions: (params = {}) => apiFetch(buildUrl('/shop/design-options', params), { method: 'GET' }),
  getDesigns: (params = {}) => apiFetch(buildUrl('/shop/designs', params), { method: 'GET' }),
  getShowcaseDesigns: (params = {}) => apiFetch(buildUrl('/shop/showcase-designs', params), { method: 'GET' }),
  deleteDesign: (id) => apiFetch(`/shop/designs/${id}`, { method: 'DELETE' }),
  cloneDesign: (id, payload) => apiFetch(`/shop/designs/${id}/clone`, { method: 'POST', body: JSON.stringify(payload) }),

 createDesign: (data) => {
    const formData = new FormData();

    const nameAr = typeof data.name === 'object' ? data.name.ar : data.name;
    const nameEn = typeof data.name === 'object' ? data.name.en : data.name;
    formData.append('name[ar]', nameAr);
    formData.append('name[en]', nameEn);

    if (data.description) {
      const descAr = typeof data.description === 'object' ? data.description.ar : data.description;
      const descEn = typeof data.description === 'object' ? data.description.en : data.description;
      if (descAr) formData.append('description[ar]', descAr);
      if (descEn) formData.append('description[en]', descEn);
    }

    if (data.size_id) {
      formData.append('size_id', data.size_id);
    } else if (data.measurements) {
      Object.keys(data.measurements).forEach(key => {
        formData.append(`measurements[${key}]`, data.measurements[key]);
      });
    }

    // The server assigns the base design price; never trust a browser-supplied amount.

    if (data.is_public !== undefined) {
      formData.append('is_public', data.is_public ? 1 : 0);
    }

    if (data.options && Array.isArray(data.options)) {
      data.options.forEach((optId) => {
        formData.append('options[]', optId);
      });
    }

    // 🚀 التحديث هنا: معالجة وإرفاق الصور المتعددة للـ FormData
    if (data.images && data.images.length > 0) {
      Array.from(data.images).forEach((file) => {
        formData.append('images[]', file);
      });
    }

    return apiFetch('/shop/designs', { method: 'POST', body: formData });
  },
  // الدالة الجديدة لتحديث التصميم (بما في ذلك حالة is_public)
  updateDesign: (id, data) => apiFetch(`/shop/designs/${id}`, { method: 'PUT', body: JSON.stringify(data) }),
};

export const orderService = {
  getOrders: (params = {}) => apiFetch(buildUrl('/shop/orders', params), { method: 'GET' }),
  getOrder: (id) => apiFetch(`/shop/orders/${id}`, { method: 'GET' }),
  createOrder: (payload) => apiFetch('/shop/orders', { method: 'POST', body: JSON.stringify(payload) }),
};

export const walletService = {
  getBalance: () => apiFetch('/account/wallet/balance', { method: 'GET' }),
  getTransactions: (params = {}) => apiFetch(buildUrl('/account/wallet/transactions', params), { method: 'GET' })
};

export const invoiceService = {
  getInvoices: (params = {}) => apiFetch(buildUrl('/account/invoices', params), { method: 'GET' })
};

export const notificationService = {
  getNotifications: (params = {}) => apiFetch(buildUrl('/account/notifications', params), { method: 'GET' }),
  markAsRead: (id) => apiFetch(`/account/notifications/${id}/read`, { method: 'PATCH' }),
  markAllAsRead: () => apiFetch('/account/notifications/read-all', { method: 'PATCH' }),
  deleteNotification: (id) => apiFetch(`/account/notifications/${id}`, { method: 'DELETE' })
};

export const reviewService = {
  createReview: (data) => apiFetch('/shop/reviews', { method: 'POST', body: JSON.stringify(data) })
};
export const couponService = {
  /**
   * دالة التحقق من الكوبون قبل الدفع
   * @param {string} code - كود الخصم
   * @param {object} payload - بيانات إضافية (مثل total_amount للتحقق من الحد الأدنى)
   */
  validate: (code, payload = {}) =>
    apiFetch('/shop/coupons/validate', {
      method: 'POST',
      body: JSON.stringify({ coupon_code: code, ...payload })
    }),
};
