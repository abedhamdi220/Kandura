import {
  getCustomerCartStorageKey,
  readCustomerCart,
  writeCustomerCart,
} from './cartStorage';

const createMemoryStorage = () => {
  const values = new Map();

  return {
    getItem: (key) => values.has(key) ? values.get(key) : null,
    setItem: (key, value) => values.set(key, String(value)),
    removeItem: (key) => values.delete(key),
  };
};

describe('customer-scoped cart storage', () => {
  test('does not use a shared key when no customer is authenticated', () => {
    expect(getCustomerCartStorageKey(null)).toBeNull();
    expect(getCustomerCartStorageKey(undefined)).toBeNull();
  });

  test('stores and reads each customer cart under a separate key', () => {
    const storage = createMemoryStorage();
    const customerAKey = getCustomerCartStorageKey(101);
    const customerBKey = getCustomerCartStorageKey(202);
    const customerACart = [{ design_id: 1, quantity: 1 }];

    writeCustomerCart(customerAKey, customerACart, storage);

    expect(readCustomerCart(customerAKey, storage)).toEqual(customerACart);
    expect(readCustomerCart(customerBKey, storage)).toEqual([]);
  });

  test('ignores malformed and non-array stored values', () => {
    const storage = createMemoryStorage();
    const key = getCustomerCartStorageKey('customer-303');

    storage.setItem(key, '{broken json');
    expect(readCustomerCart(key, storage)).toEqual([]);

    storage.setItem(key, JSON.stringify({ design_id: 7 }));
    expect(readCustomerCart(key, storage)).toEqual([]);
  });

  test('removes the key when the cart becomes empty', () => {
    const storage = createMemoryStorage();
    const key = getCustomerCartStorageKey(404);

    writeCustomerCart(key, [{ design_id: 4 }], storage);
    writeCustomerCart(key, [], storage);

    expect(storage.getItem(key)).toBeNull();
  });
});
