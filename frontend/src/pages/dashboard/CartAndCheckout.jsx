import React, { useState, useEffect, useRef, useCallback } from 'react';
import { ShoppingBag, Trash2, Shirt, CreditCard, Wallet, Banknote, Tag, MapPin, ChevronRight, Plus, Check, Sparkles, ArrowLeft } from 'lucide-react';
import { useNavigate, Link, useSearchParams } from 'react-router-dom';
import { useCart } from '../../contexts/CartContext';
import { addressService, orderService, cityService, checkoutService, couponService } from '../../services/api';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة
import { calculateCheckoutTotals } from '../../utils/checkoutPricing';
import { getLocalizedValue } from '../../utils/localizedValue';

// --- المكون الجديد: شاشة الشهادة والختم الذهبي ---
const OrderSuccessState = ({ deliveryDate }) => {
  const { t } = useTranslation(); // 🚀 تعريف الترجمة هنا أيضاً
  const navigate = useNavigate();
  const [stampVisible, setStampVisible] = useState(false);

  useEffect(() => {
    // 🚀 اهتزاز حسي للنجاح إذا كان الهاتف يدعم ذلك
    if (window.navigator && window.navigator.vibrate) window.navigator.vibrate([200, 100, 200]);
    const timer = setTimeout(() => setStampVisible(true), 800);
    return () => clearTimeout(timer);
  }, []);

  return (
    <div className="fixed inset-0 z-[9999] flex items-center justify-center bg-[#F5F0E8] p-4 font-sans">
      <div className="absolute inset-0 overflow-hidden pointer-events-none opacity-50">
        <div className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] bg-[conic-gradient(from_0deg,_var(--tw-gradient-stops))] from-kandura-gold/10 via-transparent to-kandura-gold/10 animate-[spin_10s_linear_infinite]"></div>
      </div>
      <div className="bg-white rounded-t-[50vw] rounded-b-[3rem] w-full max-w-lg p-10 sm:p-14 text-center shadow-[0_30px_60px_-15px_rgba(62,39,35,0.15)] relative border-8 border-white z-10 animate-in fade-in slide-in-from-bottom-12 duration-1000">
        <div className="absolute top-8 left-1/2 -translate-x-1/2">
           <Sparkles className="w-6 h-6 text-kandura-gold animate-pulse" />
        </div>

        {/* 🚀 Wax Stamp Animation */}
        <div className="relative w-32 h-32 mx-auto mt-8 mb-10">
          <div className={`absolute inset-0 bg-gradient-to-br from-kandura-gold to-[#B8941F] rounded-full flex items-center justify-center shadow-[0_10px_30px_rgba(212,175,55,0.5)] ${stampVisible ? 'animate-stamp' : 'opacity-0 scale-0'}`}>
             <div className="w-[85%] h-[85%] rounded-full border border-white/40 flex items-center justify-center border-dashed">
                <Check className="w-12 h-12 text-white" strokeWidth={2.5} />
             </div>
          </div>
        </div>

        <h2 className="text-4xl font-serif font-bold text-kandura-brownDark mb-4">{t('cart.success.title')}</h2>
        <p className="text-gray-500 font-light text-lg mb-10 leading-relaxed">
          {t('cart.success.desc')}
        </p>

        <div className="bg-[#FDFCFB] rounded-[2rem] p-6 mb-10 border border-gray-50 shadow-inner rtl:text-right ltr:text-left relative overflow-hidden">
          <div className="absolute rtl:left-0 ltr:right-0 top-0 w-1.5 h-full bg-kandura-gold"></div>
          <div className="flex justify-between items-center">
             <span className="text-xs text-gray-400 font-bold uppercase tracking-widest">{t('cart.success.expectedDateLabel')}</span>
             <span className="font-bold text-sm text-kandura-brownDark">{deliveryDate || t('cart.success.defaultDate')}</span>
          </div>
        </div>

        <button onClick={() => navigate('/dashboard/orders')} className="w-full bg-kandura-brownDark text-white py-5 rounded-2xl font-bold text-lg flex justify-center items-center gap-3 hover:bg-kandura-brown transition-all shadow-lg hover:shadow-xl hover:-translate-y-1">
          {t('cart.success.trackOrderBtn')} <ArrowLeft className="w-5 h-5 rtl:rotate-0 ltr:rotate-180" />
        </button>
      </div>
    </div>
  );
};

// تأثير التحميل الفاخر للأزرار
const ButtonLoader = () => (
  <div className="dots-loader"><span></span><span></span><span></span></div>
);

export const CartAndCheckout = () => {
  const { t, i18n } = useTranslation(); // 🚀 تعريف الترجمة للمكون الأساسي
  const { cartItems, removeFromCart, updateQuantity, clearCart, subtotal } = useCart();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();

  const [addresses, setAddresses] = useState([]);
  const [cities, setCities] = useState([]);
  const [checkoutData, setCheckoutData] = useState({ address_id: '', payment_method: 'cash', note: '', coupon_code: '' });

  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isApplyingCoupon, setIsApplyingCoupon] = useState(false);
  const [discount, setDiscount] = useState(0);
  const [showSuccess, setShowSuccess] = useState(false);
  const [isVerifyingPayment, setIsVerifyingPayment] = useState(false);
  const [pendingPaymentOrderId, setPendingPaymentOrderId] = useState(null);
  const [checkoutConfig, setCheckoutConfig] = useState({ shipping_cost: 20, tax_rate: 0.15, currency: 'AED' });
  const appliedCouponSubtotal = useRef(null);

  const [feedbackMsg, setFeedbackMsg] = useState(null);
  const showFeedback = useCallback((text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 4000);
  }, []);

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      try {
        const [addrRes, cityRes, configRes] = await Promise.all([
          addressService.getAddresses().catch(() => ({ data: [] })),
          cityService.getCities().catch(() => ({ data: [] })),
          checkoutService.getConfig().catch(() => null),
        ]);
        const addrList = Array.isArray(addrRes.data) ? addrRes.data : (addrRes.data?.data || []);
        const cityList = Array.isArray(cityRes.data) ? cityRes.data : (cityRes.data?.data || []);
        setAddresses(addrList);
        setCities(cityList);

        if (configRes?.data) {
          setCheckoutConfig((current) => ({
            ...current,
            ...configRes.data,
            shipping_cost: Number(configRes.data.shipping_cost ?? current.shipping_cost),
          }));
        }

        const defaultAddr = addrList.find(a => a.is_default);
        if (defaultAddr) setCheckoutData(prev => ({ ...prev, address_id: defaultAddr.id }));
        else if (addrList.length > 0) setCheckoutData(prev => ({ ...prev, address_id: addrList[0].id }));
      } catch (err) {} finally { setIsLoading(false); }
    };
    loadData();
  }, []);

  const shippingCost = Number(checkoutConfig.shipping_cost ?? 20);
  const taxRate = Number(checkoutConfig.tax_rate ?? 0.15);
  const { taxAmount, total } = calculateCheckoutTotals({
    subtotal,
    discount,
    shippingCost,
    taxRate,
  });

  useEffect(() => {
    const checkoutStatus = searchParams.get('checkout');
    if (!checkoutStatus) return;

    const nextParams = new URLSearchParams(searchParams);
    const orderId = nextParams.get('order_id');
    nextParams.delete('checkout');
    nextParams.delete('order_id');
    setSearchParams(nextParams, { replace: true });

    if (checkoutStatus === 'cancelled') {
      showFeedback(t('cart.feedback.paymentCancelled'), 'error');
      return;
    }

    if (checkoutStatus !== 'success') return;

    if (!orderId || !/^\d+$/.test(orderId)) {
      showFeedback(t('cart.feedback.paymentNotVerified'), 'error');
      return;
    }

    setIsVerifyingPayment(true);
    setPendingPaymentOrderId(orderId);
  }, [searchParams, setSearchParams, showFeedback, t]);

  useEffect(() => {
    if (!pendingPaymentOrderId) return undefined;

    let isActive = true;
    orderService.getOrder(pendingPaymentOrderId)
      .then((response) => {
        if (!isActive) return;
        const order = response.data?.order || response.data;
        if (String(order?.id) !== pendingPaymentOrderId || order?.payment_status !== 'paid') {
          throw new Error('Payment is not confirmed for this order.');
        }

        clearCart();
        appliedCouponSubtotal.current = null;
        setDiscount(0);
        setShowSuccess(true);
      })
      .catch(() => {
        if (isActive) showFeedback(t('cart.feedback.paymentNotVerified'), 'error');
      })
      .finally(() => {
        if (isActive) {
          setIsVerifyingPayment(false);
          setPendingPaymentOrderId(null);
        }
      });

    return () => { isActive = false; };
  }, [pendingPaymentOrderId, clearCart, showFeedback, t]);

  useEffect(() => {
    if (appliedCouponSubtotal.current !== null && appliedCouponSubtotal.current !== subtotal) {
      appliedCouponSubtotal.current = null;
      setDiscount(0);
      setCheckoutData(prev => ({ ...prev, coupon_code: '' }));
      showFeedback(t('cart.feedback.couponRemoved'), 'error');
    }
  }, [subtotal, t]);

  const handleApplyCoupon = async () => {
    if (!checkoutData.coupon_code.trim()) return showFeedback(t('cart.feedback.emptyCoupon'));
    setIsApplyingCoupon(true);
    try {
      const res = await couponService.validate(checkoutData.coupon_code, { total_amount: subtotal });
      setDiscount(Number(res.data?.discount_amount ?? 0));
      appliedCouponSubtotal.current = subtotal;
      showFeedback(t('cart.feedback.couponSuccess'), 'success');
    } catch (err) {
      setDiscount(0);
      appliedCouponSubtotal.current = null;
      setCheckoutData(prev => ({...prev, coupon_code: ''}));
      showFeedback(t('cart.feedback.couponInvalid'));
    } finally { setIsApplyingCoupon(false); }
  };

  const handleCheckout = async () => {
    if (!checkoutData.address_id) return showFeedback(t('cart.feedback.missingAddress'));

    // 🚀 Haptic Feedback (تفاعل حسي استعداداً للدفع)
    if (window.navigator && window.navigator.vibrate) window.navigator.vibrate(50);

    setIsSubmitting(true);
    const payload = {
      ...checkoutData,
      items: cartItems.map(item => ({
        design_id: item.design_id,
        quantity: item.quantity,
        // Optional add-ons selected for this design are validated and priced by Laravel.
        options: item.options || [],
      })),
    };
    if (!payload.coupon_code) delete payload.coupon_code;

    try {
      const res = await orderService.createOrder(payload);
      if (checkoutData.payment_method === 'card') {
        const redirectUrl = res.data?.payment_meta?.redirect_url || res.data?.payment_meta?.checkout_url;
        let parsedRedirectUrl;
        try {
          parsedRedirectUrl = new URL(redirectUrl);
        } catch (error) {
          parsedRedirectUrl = null;
        }

        if (!parsedRedirectUrl || parsedRedirectUrl.protocol !== 'https:') {
          throw new Error('The payment provider did not return a valid secure checkout URL.');
        }

        // Keep the cart until the backend verifies the Stripe payment and returns to this page.
        window.location.assign(parsedRedirectUrl.toString());
        return;
      }

      clearCart();
      appliedCouponSubtotal.current = null;
      setShowSuccess(true);
    } catch (err) {
      showFeedback(t('cart.feedback.checkoutError'));
    } finally {
      setIsSubmitting(false);
    }
  };

  const currentLocale = i18n.resolvedLanguage || i18n.language;
  const getCityName = (addr) => {
    const cityObj = addr.city || cities.find(c => c.id === Number(addr.city_id));
    return getLocalizedValue(cityObj?.name, currentLocale) || t('cart.common.noCity');
  };
  const getStreetName = (addr) => getLocalizedValue(addr.street, currentLocale);

  // 🚀 إظهار الشهادة السينمائية
  if (showSuccess) return <OrderSuccessState deliveryDate={null} />;

  if (isVerifyingPayment) {
    return (
      <div className="min-h-[60vh] flex items-center justify-center text-kandura-brownDark font-bold" role="status" aria-live="polite">
        {t('cart.feedback.verifyingPayment')}
      </div>
    );
  }

  if (cartItems.length === 0) {
    return (
      <div className="bg-white/80 backdrop-blur-xl rounded-[3rem] shadow-[0_15px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-12 sm:p-24 text-center min-h-[70vh] flex flex-col items-center justify-center animate-in fade-in zoom-in-95 duration-700 max-w-[1200px] mx-auto">
        <div className="relative w-32 h-32 mx-auto mb-8 flex items-center justify-center">
          <div className="absolute inset-0 border-2 border-dashed border-kandura-gold/30 rounded-full animate-[spin_20s_linear_infinite]"></div>
          <div className="w-24 h-24 bg-[#F5F0E8] rounded-full flex items-center justify-center shadow-inner"><ShoppingBag className="w-10 h-10 text-kandura-brownDark/40" strokeWidth={1} /></div>
        </div>
        <h2 className="text-4xl font-serif font-bold text-kandura-brownDark mb-4">{t('cart.empty.title')}</h2>
        <p className="text-gray-500 mb-10 max-w-lg mx-auto font-light text-lg leading-relaxed">{t('cart.empty.desc')}</p>
        <div className="flex flex-col sm:flex-row items-center gap-5">
          <button onClick={() => navigate('/builder')} className="w-full sm:w-auto bg-kandura-brownDark text-white px-10 py-4 rounded-2xl font-bold hover:bg-kandura-brown transition-all shadow-lg hover:-translate-y-1">{t('cart.empty.createBtn')}</button>
          <button onClick={() => navigate('/explore')} className="w-full sm:w-auto bg-[#FDFCFB] text-kandura-brownDark border border-gray-100 px-10 py-4 rounded-2xl font-bold hover:border-kandura-gold/30 hover:bg-white transition-all shadow-sm">{t('cart.empty.exploreBtn')}</button>
        </div>
      </div>
    );
  }

  return (
    <div className="animate-in fade-in slide-in-from-bottom-8 duration-700 max-w-[1400px] mx-auto relative">
      {feedbackMsg && <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-8 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}><Sparkles className="w-4 h-4" /> {feedbackMsg.text}</div>}

      <div className="flex items-center gap-3 text-sm text-gray-400 mb-8 font-medium">
        <Link to="/dashboard" className="hover:text-kandura-brownDark transition-colors">{t('cart.header.dashboard')}</Link>
        <ChevronRight className="w-4 h-4 text-gray-300 rtl:rotate-0 ltr:rotate-180" />
        <span className="text-kandura-brownDark font-bold flex items-center gap-2">{t('cart.header.cart')} <span className="bg-kandura-gold/10 text-kandura-gold px-2 py-0.5 rounded-md text-xs">{cartItems.length}</span></span>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div className="lg:col-span-7 space-y-6">
          <div className="bg-white/80 backdrop-blur-xl rounded-[2.5rem] shadow-[0_15px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-8 sm:p-10">
            <h2 className="text-3xl font-serif font-bold text-kandura-brownDark mb-8 flex items-center gap-4"><div className="w-12 h-12 rounded-full bg-[#F5F0E8] flex items-center justify-center"><ShoppingBag className="w-5 h-5 text-kandura-gold" strokeWidth={1.5} /></div>{t('cart.items.title')}</h2>
            <div className="space-y-6">
              {cartItems.map((item, idx) => {
                const itemName = getLocalizedValue(item.name, i18n.resolvedLanguage || i18n.language);
                return (
                <div key={item.design_id} className="group flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 py-6 border-b border-gray-100 border-dashed last:border-0 last:pb-0 animate-in fade-in slide-in-from-right-4 fill-mode-both" style={{ animationDelay: `${idx * 150}ms` }}>
                  <div className="flex items-center gap-6 flex-1">
                    <div className="w-24 h-32 bg-[#F5F0E8] rounded-2xl flex items-center justify-center shrink-0 border border-white shadow-sm overflow-hidden relative group-hover:shadow-md transition-all duration-500">
                      {item.image ? <img src={item.image} alt={itemName} className="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" /> : <Shirt className="w-10 h-10 text-kandura-brownDark/20" strokeWidth={1} />}
                    </div>
                    <div>
                      <h3 className="font-serif font-bold text-kandura-brownDark text-2xl leading-tight mb-2 line-clamp-1">{itemName}</h3>
                      <p className="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">{item.displayDetails}</p>
                      <div className="text-kandura-gold font-bold text-lg">{item.price} <span className="text-xs text-gray-400 font-sans">{t('cart.common.currency')}</span></div>
                    </div>
                  </div>
                  <div className="flex items-center justify-between w-full sm:w-auto gap-8 mt-4 sm:mt-0">
                    <div className="flex items-center bg-[#FDFCFB] rounded-2xl border border-gray-100 p-1.5 shadow-inner">
                      <button onClick={() => updateQuantity(item.design_id, 1)} className="w-10 h-10 rounded-xl text-gray-500 hover:bg-white hover:shadow-sm hover:text-kandura-brownDark transition-all font-medium text-lg">+</button>
                      <span className="w-12 text-center font-bold text-kandura-brownDark text-base">{item.quantity}</span>
                      <button onClick={() => updateQuantity(item.design_id, -1)} className="w-10 h-10 rounded-xl text-gray-500 hover:bg-white hover:shadow-sm hover:text-kandura-brownDark transition-all font-medium text-lg">-</button>
                    </div>
                    <button onClick={() => removeFromCart(item.design_id)} className="p-3 bg-gray-50 text-gray-400 hover:text-red-500 hover:bg-red-50 hover:shadow-sm rounded-2xl transition-all" title={t('cart.items.removeTooltip')}><Trash2 className="w-5 h-5" /></button>
                  </div>
                </div>
                );
              })}
            </div>
          </div>
        </div>

        {/* Checkout Invoice */}
        <div className="lg:col-span-5 bg-[#F5F0E8] rounded-[3rem] shadow-[0_20px_50px_-15px_rgba(62,39,35,0.15)] p-8 sm:p-10 lg:sticky lg:top-28 relative overflow-hidden">
          <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-5 mix-blend-overlay pointer-events-none"></div>
          <h2 className="text-2xl font-serif font-bold text-kandura-brownDark mb-8 relative z-10">{t('cart.checkout.title')}</h2>

          <div className="space-y-8 relative z-10">
            <div>
              <label className="flex items-center gap-2 text-xs font-bold text-gray-500 uppercase tracking-wider mb-4"><MapPin className="w-4 h-4 text-kandura-gold" /> {t('cart.checkout.addressLabel')}</label>
              {isLoading ? <div className="h-16 bg-white/50 rounded-2xl loader-thread"></div> : addresses.length > 0 ? (
                <div className="relative">
                  <select className="w-full p-5 rounded-2xl border-2 border-white bg-[#FDFCFB] outline-none focus:border-kandura-gold/50 appearance-none cursor-pointer font-bold text-kandura-brownDark shadow-sm transition-colors" value={checkoutData.address_id} onChange={e => setCheckoutData({...checkoutData, address_id: e.target.value})}>
                    {addresses.map(addr => <option key={addr.id} value={addr.id}>{getStreetName(addr)} - ({getCityName(addr)})</option>)}
                  </select>
                  <ChevronRight className="absolute rtl:left-5 ltr:right-5 top-1/2 -translate-y-1/2 w-5 h-5 text-kandura-gold rtl:rotate-90 ltr:-rotate-90 pointer-events-none" />
                </div>
              ) : (
                <div className="bg-white/60 border border-white rounded-2xl p-6 flex flex-col items-center justify-center text-center shadow-sm">
                  <p className="text-sm text-gray-500 font-medium mb-4">{t('cart.checkout.noAddressInfo')}</p>
                  <button onClick={() => navigate('/dashboard/addresses')} className="bg-kandura-brownDark text-white px-6 py-3 rounded-xl text-sm font-bold hover:bg-kandura-brown transition-all shadow-md flex items-center gap-2 hover:-translate-y-0.5"><Plus className="w-4 h-4" /> {t('cart.checkout.addAddressBtn')}</button>
                </div>
              )}
            </div>

            <div>
              <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">{t('cart.checkout.paymentLabel')}</label>
              <div className="grid grid-cols-3 gap-3 sm:gap-4">
                {[{ id: 'cash', icon: Banknote, label: t('cart.checkout.paymentMethods.cash') }, { id: 'card', icon: CreditCard, label: t('cart.checkout.paymentMethods.card') }, { id: 'wallet', icon: Wallet, label: t('cart.checkout.paymentMethods.wallet') }].map((method) => (
                  <button key={method.id} onClick={() => setCheckoutData({...checkoutData, payment_method: method.id})} className={`p-4 rounded-2xl border-2 flex flex-col items-center gap-3 transition-all duration-300 ${checkoutData.payment_method === method.id ? 'border-kandura-brownDark bg-kandura-brownDark text-white shadow-lg scale-[1.02]' : 'border-white bg-[#FDFCFB] text-gray-400 hover:border-kandura-gold/30 hover:text-kandura-brownDark'}`}>
                    <method.icon className={`w-6 h-6 ${checkoutData.payment_method === method.id ? 'text-kandura-gold' : ''}`} strokeWidth={1.5} /><span className="text-sm font-bold">{method.label}</span>
                  </button>
                ))}
              </div>
            </div>

            <div>
              <label className="flex items-center gap-2 text-xs font-bold text-gray-500 uppercase tracking-wider mb-4"><Tag className="w-4 h-4 text-kandura-gold" /> {t('cart.checkout.couponLabel')} <span className="text-gray-400 font-normal lowercase">{t('cart.checkout.optional')}</span></label>
              <div className="flex gap-3">
                <div className="relative flex-1">
                  <input type="text" placeholder={t('cart.checkout.couponPlaceholder')} className="w-full p-4 rounded-2xl border-2 border-white bg-[#FDFCFB] outline-none focus:border-kandura-gold/50 transition-all uppercase placeholder:normal-case rtl:placeholder:text-right ltr:placeholder:text-left font-bold text-kandura-brownDark shadow-sm disabled:opacity-60" dir="ltr" value={checkoutData.coupon_code} onChange={e => setCheckoutData({...checkoutData, coupon_code: e.target.value.trim()})} disabled={discount > 0} />
                </div>
                <button onClick={handleApplyCoupon} disabled={isApplyingCoupon || !checkoutData.coupon_code || discount > 0} className={`px-8 rounded-2xl font-bold transition-all shadow-sm flex items-center justify-center min-w-[100px] ${discount > 0 ? 'bg-green-500 text-white shadow-green-500/20' : 'bg-kandura-gold text-kandura-brownDark hover:bg-[#E5C158] disabled:opacity-50'}`}>
                  {isApplyingCoupon ? <ButtonLoader /> : (discount > 0 ? <Check className="w-5 h-5" /> : t('cart.checkout.applyBtn'))}
                </button>
              </div>
            </div>

            <div className="bg-white/60 p-6 rounded-[2rem] space-y-4 text-sm border border-white shadow-sm relative">
               <div className="flex justify-between items-center"><span className="text-gray-500 font-bold">{t('cart.summary.subtotal')}</span><span className="font-bold text-kandura-brownDark text-base">{subtotal} {t('cart.common.currency')}</span></div>
               <div className="flex justify-between items-center"><span className="text-gray-500 font-bold">{t('cart.summary.shipping')}</span><span className="font-bold text-kandura-brownDark text-base">{shippingCost} {t('cart.common.currency')}</span></div>
               {discount > 0 && <div className="flex justify-between items-center text-kandura-gold bg-kandura-gold/10 p-3 rounded-xl border border-kandura-gold/20"><span className="font-bold flex items-center gap-2"><Sparkles className="w-4 h-4"/> {t('cart.summary.discountApplied')}</span><span className="font-bold text-base" dir="ltr">- {discount} {t('cart.common.currency')}</span></div>}
               <div className="flex justify-between items-center"><span className="text-gray-500 font-bold">{t('cart.summary.tax')} ({Math.round(taxRate * 100)}%)</span><span className="font-bold text-kandura-brownDark text-base">{taxAmount.toFixed(2)} {t('cart.common.currency')}</span></div>
               <div className="flex justify-between items-end pt-5 border-t border-dashed border-gray-300 mt-4"><span className="text-xs font-bold text-gray-400 uppercase tracking-widest">{t('cart.summary.total')}</span><span className="font-serif font-bold text-4xl text-kandura-brownDark">{total} <span className="text-sm font-sans text-gray-500 font-normal">{t('cart.common.currency')}</span></span></div>
            </div>

            <button onClick={handleCheckout} disabled={isSubmitting || !checkoutData.address_id || cartItems.length === 0} className="w-full bg-kandura-brownDark text-white py-5 rounded-2xl font-bold text-lg hover:bg-kandura-brown transition-all shadow-[0_15px_30px_-10px_rgba(42,26,23,0.5)] transform hover:-translate-y-1 disabled:opacity-50 disabled:transform-none disabled:shadow-none flex justify-center items-center gap-3">
              {isSubmitting ? <ButtonLoader /> : t('cart.checkout.submitBtn')}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};
