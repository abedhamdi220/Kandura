import React, { createContext, useContext, useState, useMemo, useEffect, useCallback } from 'react';
import { useAuth } from './AuthContext';
import { getCustomerCartStorageKey, readCustomerCart, writeCustomerCart } from '../utils/cartStorage';

const CartContext = createContext(null);
const LEGACY_CART_KEY = 'kandura_cart';

export const CartProvider = ({ children }) => {
  const { user } = useAuth();
  const customerId = user?.id == null ? null : String(user.id);
  const storageKey = getCustomerCartStorageKey(customerId);

  // A cart belongs to one customer. Never hydrate a signed-out session from
  // another customer's storage entry or from the former shared cart key.
  const [cartState, setCartState] = useState(() => ({
    customerId,
    items: readCustomerCart(storageKey, localStorage),
  }));

  const cartItems = cartState.customerId === customerId ? cartState.items : [];

  useEffect(() => {
    // The old unscoped key could expose one customer's private designs to the
    // next account using the same browser. It is intentionally not migrated.
    localStorage.removeItem(LEGACY_CART_KEY);
  }, []);

  useEffect(() => {
    if (cartState.customerId === customerId) return;

    setCartState({
      customerId,
      items: readCustomerCart(storageKey, localStorage),
    });
  }, [cartState.customerId, customerId, storageKey]);

  useEffect(() => {
    // Do not persist a previous customer's state during an account transition,
    // and do not keep a signed-out cart in shared browser storage.
    if (cartState.customerId !== customerId || !storageKey) return;

    writeCustomerCart(storageKey, cartState.items, localStorage);
  }, [cartState, customerId, storageKey]);

  const updateCartItems = useCallback((updater) => {
    setCartState((current) => {
      const currentItems = current.customerId === customerId
        ? current.items
        : readCustomerCart(storageKey, localStorage);
      const nextItems = typeof updater === 'function' ? updater(currentItems) : updater;

      return {
        customerId,
        items: Array.isArray(nextItems) ? nextItems : [],
      };
    });
  }, [customerId, storageKey]);

  const addToCart = useCallback((item) => {
    updateCartItems((previousItems) => {
      const existing = previousItems.find((cartItem) => cartItem.design_id === item.design_id);

      if (existing) {
        return previousItems.map((cartItem) => (
          cartItem.design_id === item.design_id
            ? { ...cartItem, quantity: cartItem.quantity + 1 }
            : cartItem
        ));
      }

      return [...previousItems, { ...item, quantity: 1 }];
    });
  }, [updateCartItems]);

  const updateQuantity = useCallback((id, delta) => {
    updateCartItems((previousItems) => previousItems.map((item) => {
      if (item.design_id !== id) return item;
      const newQuantity = item.quantity + delta;
      return newQuantity > 0 ? { ...item, quantity: newQuantity } : item;
    }));
  }, [updateCartItems]);

  const removeFromCart = useCallback((id) => {
    updateCartItems((previousItems) => previousItems.filter((item) => item.design_id !== id));
  }, [updateCartItems]);

  const clearCart = useCallback(() => {
    if (storageKey) localStorage.removeItem(storageKey);
    setCartState({ customerId, items: [] });
  }, [customerId, storageKey]);

  const subtotal = useMemo(
    () => cartItems.reduce((sum, item) => sum + (Number(item.price) * Number(item.quantity)), 0),
    [cartItems]
  );

  return (
    <CartContext.Provider value={{ cartItems, addToCart, removeFromCart, updateQuantity, clearCart, subtotal }}>
      {children}
    </CartContext.Provider>
  );
};

export const useCart = () => useContext(CartContext);
