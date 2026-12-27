/** Return a storage key scoped to one authenticated customer. */
export const getCustomerCartStorageKey = (customerId) => {
  if (customerId === null || customerId === undefined || String(customerId).trim() === '') {
    return null;
  }

  return `kandura_cart:${String(customerId)}`;
};

/** Read only the current customer's cart; never fall back to an unscoped key. */
export const readCustomerCart = (storageKey, storage) => {
  if (!storageKey || !storage) return [];

  try {
    const savedCart = storage.getItem(storageKey);
    const parsedCart = savedCart ? JSON.parse(savedCart) : [];
    return Array.isArray(parsedCart) ? parsedCart : [];
  } catch (_error) {
    return [];
  }
};

/** Persist the current customer's cart and remove empty carts from storage. */
export const writeCustomerCart = (storageKey, items, storage) => {
  if (!storageKey || !storage) return;

  if (!Array.isArray(items) || items.length === 0) {
    storage.removeItem(storageKey);
    return;
  }

  storage.setItem(storageKey, JSON.stringify(items));
};
