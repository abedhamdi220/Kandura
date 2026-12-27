import { describe, expect, it } from 'vitest';
import { calculateCheckoutTotals } from './checkoutPricing';

describe('checkout pricing', () => {
  it('calculates VAT on discounted products only and excludes shipping', () => {
    expect(calculateCheckoutTotals({
      subtotal: 225,
      discount: 22.5,
      shippingCost: 20,
      taxRate: 0.15,
    })).toEqual({
      taxableAmount: 202.5,
      taxAmount: 30.38,
      total: 252.88,
    });
  });

  it('does not allow a discount to create a negative taxable amount', () => {
    expect(calculateCheckoutTotals({
      subtotal: 100,
      discount: 150,
      shippingCost: 20,
      taxRate: 0.15,
    })).toEqual({
      taxableAmount: 0,
      taxAmount: 0,
      total: 20,
    });
  });

  it('rounds the tax amount to currency precision before calculating the total', () => {
    expect(calculateCheckoutTotals({
      subtotal: 10.05,
      discount: 0,
      shippingCost: 20,
      taxRate: 0.15,
    })).toEqual({
      taxableAmount: 10.05,
      taxAmount: 1.51,
      total: 31.56,
    });
  });
});
