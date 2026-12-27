/**
 * Keep checkout display arithmetic aligned with Laravel's persisted order totals.
 * VAT applies to products after discount; shipping is not part of the tax base.
 */
const roundMoney = (value) => Math.round((Number(value) + Number.EPSILON) * 100) / 100;

export const calculateCheckoutTotals = ({
  subtotal = 0,
  discount = 0,
  shippingCost = 0,
  taxRate = 0,
}) => {
  const safeSubtotal = Math.max(0, roundMoney(subtotal));
  const safeDiscount = Math.min(safeSubtotal, Math.max(0, roundMoney(discount)));
  const taxableAmount = roundMoney(Math.max(0, safeSubtotal - safeDiscount));
  const safeShipping = Math.max(0, roundMoney(shippingCost));
  const safeTaxRate = Math.max(0, Number(taxRate) || 0);
  const taxAmount = roundMoney(taxableAmount * safeTaxRate);

  return {
    taxableAmount,
    taxAmount,
    total: roundMoney(taxableAmount + safeShipping + taxAmount),
  };
};
