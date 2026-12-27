import React, { useState, useEffect } from 'react';
import { Star, CheckCircle2, Loader2, MessageSquare, Sparkles, Bookmark, Clock } from 'lucide-react';
import { orderService, reviewService } from '../../services/api';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة

// --- المكون الإبداعي: بطاقة المشغل الفاخرة ---
const LuxuryOrderTag = () => (
  <div className="relative w-14 h-20 bg-kandura-brownDark rounded-b-2xl rounded-t-md flex flex-col items-center justify-start pt-3 shrink-0 shadow-lg group-hover:shadow-[0_20px_40px_rgba(212,175,55,0.25)] group-hover:-translate-y-2 transition-all duration-500 border border-white/10">
    <div className="absolute -top-5 left-1/2 -translate-x-1/2 w-0.5 h-6 bg-gradient-to-b from-transparent to-kandura-gold"></div>
    <div className="w-3 h-3 bg-[#FDFCFB] rounded-full shadow-inner mb-3 z-10 border border-kandura-brownDark"></div>
    <span className="font-serif text-kandura-gold font-bold text-xl leading-none">K</span>
    <div className="w-6 h-0.5 bg-kandura-gold/20 mt-2 rounded-full"></div>
    <div className="w-4 h-0.5 bg-kandura-gold/20 mt-1.5 rounded-full"></div>
  </div>
);

const ReviewModal = ({ order, onClose, onSuccess }) => {
  const { t } = useTranslation(); // 🚀 تعريف الترجمة
  const [rating, setRating] = useState(0);
  const [hoveredRating, setHoveredRating] = useState(0);
  const [comment, setComment] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const handleSubmit = async () => {
    if (rating === 0) return setErrorMsg(t('orders.modal.missingRating'));
    setIsSubmitting(true); setErrorMsg('');
    const payload = { type: 'order', id: order.id, order_number: order.order_number, rating: rating, comment: { ar: comment, en: comment } };
    try { await reviewService.createReview(payload); onSuccess(); }
    catch (e) { setErrorMsg(e.message || t('orders.modal.error')); }
    finally { setIsSubmitting(false); }
  };

  return (
    <div className="fixed inset-0 bg-kandura-brownDark/60 backdrop-blur-md z-50 flex items-center justify-center p-4 animate-in fade-in duration-300">
      <div className="bg-white rounded-[2.5rem] shadow-[0_20px_60px_-15px_rgba(0,0,0,0.3)] w-full max-w-md p-8 sm:p-10 animate-in zoom-in-95 border border-white/20 relative overflow-hidden">
        <div className="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-kandura-gold to-kandura-goldDark"></div>
        <div className="text-center mb-8 mt-2">
          <div className="inline-flex items-center justify-center w-12 h-12 rounded-full bg-[#F5F0E8] mb-4"><Star className="w-5 h-5 text-kandura-gold" /></div>
          <h3 className="text-3xl font-serif font-bold text-kandura-brownDark mb-2">{t('orders.modal.title')}</h3>
          <p className="text-sm text-gray-500 font-light">{t('orders.modal.subtitle')} <span className="font-bold text-kandura-brownDark font-serif">{order.formatted_number || order.order_number}</span></p>
        </div>
        {errorMsg && <div className="mb-6 p-3 bg-red-50 text-red-600 text-sm font-bold rounded-xl text-center border border-red-100 animate-in fade-in">{errorMsg}</div>}
        <div className="flex justify-center gap-3 mb-8" dir="ltr">
          {[1, 2, 3, 4, 5].map(star => (
            <button key={star} type="button" onMouseEnter={() => setHoveredRating(star)} onMouseLeave={() => setHoveredRating(0)} onClick={() => setRating(star)} className="p-1 transition-transform hover:scale-110">
              <Star className={`w-10 h-10 transition-colors duration-300 ${(hoveredRating || rating) >= star ? 'fill-kandura-gold text-kandura-gold drop-shadow-sm' : 'text-gray-200'}`} strokeWidth={1} />
            </button>
          ))}
        </div>
        <textarea className="w-full p-5 rounded-2xl border-2 border-gray-100 bg-[#FDFCFB] focus:bg-white focus:border-kandura-gold/50 outline-none text-base resize-none h-32 transition-all placeholder:text-gray-300 text-kandura-brownDark mb-8" placeholder={t('orders.modal.placeholder')} value={comment} onChange={e => setComment(e.target.value)}></textarea>
        <div className="flex gap-4">
          <button onClick={onClose} className="flex-1 py-4 rounded-2xl text-gray-500 font-bold hover:bg-gray-50 transition-colors">{t('orders.modal.closeBtn')}</button>
          <button onClick={handleSubmit} disabled={isSubmitting} className="flex-[2] py-4 rounded-2xl bg-kandura-brownDark text-white font-bold hover:bg-kandura-brown transition-all shadow-lg flex justify-center items-center gap-2 disabled:opacity-50 hover:-translate-y-1">
            {isSubmitting ? <Loader2 className="w-5 h-5 animate-spin text-kandura-gold" /> : t('orders.modal.submitBtn')}
          </button>
        </div>
      </div>
    </div>
  );
};

export const OrdersAndReviews = () => {
  const { t } = useTranslation(); // 🚀 تعريف الترجمة
  const [orders, setOrders] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [selectedOrderForReview, setSelectedOrderForReview] = useState(null);
  const [toast, setToast] = useState(null);

  const fetchOrders = async () => {
    setIsLoading(true);
    try {
      const res = await orderService.getOrders();
      setOrders(res.data?.data || res.data || []);
    } catch (e) {} finally { setIsLoading(false); }
  };

  useEffect(() => { fetchOrders(); }, []);

  const getCommentText = (commentData) => {
    if (!commentData) return null;
    if (typeof commentData === 'object') return commentData.ar || commentData.en || null;
    return String(commentData);
  };

  const showToast = (msg) => { setToast(msg); setTimeout(() => setToast(null), 3000); };

  return (
    <div className="bg-white/80 backdrop-blur-xl rounded-[2.5rem] shadow-[0_10px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-6 sm:p-10 animate-in fade-in duration-700">

      {toast && (
        <div className="fixed top-24 left-1/2 -translate-x-1/2 px-6 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20">
          <Sparkles className="w-4 h-4" /> {toast}
        </div>
      )}

      {/* Header */}
      <div className="mb-12 border-b border-gray-100 pb-8 flex items-center gap-5">
        <div className="w-14 h-14 rounded-full bg-[#F5F0E8] flex items-center justify-center shadow-inner">
          <Bookmark className="w-6 h-6 text-kandura-brownDark" strokeWidth={1.5} />
        </div>
        <div>
          <h2 className="text-3xl font-serif font-bold text-kandura-brownDark mb-1">{t('orders.header.title')}</h2>
          <p className="text-gray-500 font-light text-lg">{t('orders.header.desc')}</p>
        </div>
      </div>

      {isLoading ? (
        <div className="space-y-6">
          {[1, 2, 3].map(i => (
            <div key={i} className="h-32 bg-[#FDFCFB] rounded-[2rem] border border-gray-50 animate-pulse flex items-center p-6 gap-6">
               <div className="w-12 h-16 bg-[#F5F0E8] rounded-md"></div>
               <div className="flex-1 space-y-3">
                 <div className="h-5 bg-gray-100 rounded-md w-1/4"></div>
                 <div className="h-4 bg-gray-50 rounded-md w-1/3"></div>
               </div>
            </div>
          ))}
        </div>
      ) : orders.length === 0 ? (
        <div className="text-center py-24 bg-[#FDFCFB] rounded-[2.5rem] border border-dashed border-gray-200">
          <div className="relative w-24 h-24 mx-auto mb-8 flex items-center justify-center">
             <div className="absolute inset-0 border-2 border-kandura-gold/30 border-dashed rounded-full animate-[spin_15s_linear_infinite]"></div>
             {/* بطاقة فارغة شفافة تعبيراً عن غياب الطلبات */}
             <div className="w-8 h-12 border-2 border-kandura-brownDark/20 rounded-b-lg rounded-t-sm flex items-start justify-center pt-1.5"><div className="w-1.5 h-1.5 rounded-full border border-kandura-brownDark/20"></div></div>
          </div>
          <h3 className="text-2xl font-serif font-bold text-kandura-brownDark mb-3">{t('orders.empty.title')}</h3>
          <p className="text-gray-500 font-light max-w-sm mx-auto text-lg">{t('orders.empty.desc')}</p>
        </div>
      ) : (
        <div className="space-y-6">
          {orders.map((order, idx) => {
            const safeStatus = order.status ? String(order.status).toLowerCase() : '';
            const isCompleted = safeStatus === 'completed';
            const hasReviewed = Array.isArray(order.reviews) && order.reviews.length > 0;
            const userReview = hasReviewed ? order.reviews[0] : null;
            const commentText = userReview ? getCommentText(userReview.comment) : null;

            return (
              <div key={order.id} className="p-6 sm:p-8 rounded-[2rem] border border-gray-50 bg-[#FDFCFB] hover:bg-white hover:border-kandura-gold/30 hover:shadow-[0_20px_40px_-15px_rgba(62,39,35,0.08)] hover:-translate-y-1 transition-all duration-500 group animate-in fade-in slide-in-from-bottom-8 fill-mode-both" style={{ animationDelay: `${idx * 150}ms` }}>

                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
                  <div className="flex items-center gap-6 w-full sm:w-auto">
                    {/* The Atelier Tag */}
                    <LuxuryOrderTag />

                    <div className="flex-1">
                      <span className="text-[10px] uppercase tracking-widest text-gray-400 font-bold mb-1 block">{t('orders.card.itemNumber')}</span>
                      <h4 className="font-serif font-bold text-kandura-brownDark text-2xl tracking-tight leading-none mb-2">{order.formatted_number || order.order_number}</h4>
                      <p className="text-sm text-gray-500 flex items-center gap-2">
                        <Clock className="w-4 h-4" /> {order.created_at?.split(' ')[0]}
                      </p>
                    </div>
                  </div>

                  <div className="flex flex-wrap sm:flex-nowrap items-center justify-end gap-6 w-full sm:w-auto pt-4 sm:pt-0 border-t sm:border-0 border-gray-100">
                    <div className="rtl:text-right ltr:text-left hidden sm:block">
                      <span className="text-[10px] uppercase tracking-widest text-gray-400 font-bold mb-1 block">{t('orders.card.investment')}</span>
                      <span className="font-serif font-bold text-2xl text-kandura-brownDark">{order.grand_total} <span className="text-sm font-sans font-normal text-gray-500">{t('orders.card.currency')}</span></span>
                    </div>

                    <span className={`px-5 py-2.5 rounded-xl text-xs font-bold w-full sm:w-auto text-center shadow-sm border ${
                      isCompleted ? 'bg-[#F5F0E8] border-kandura-gold/20 text-kandura-brownDark' : 'bg-white border-gray-200 text-gray-600'
                    }`}>
                      {order.status_label || order.status}
                    </span>

                    {isCompleted && !hasReviewed && (
                      <button onClick={() => setSelectedOrderForReview(order)} className="px-6 py-2.5 bg-kandura-brownDark text-white rounded-xl text-sm font-bold flex items-center justify-center gap-2 hover:bg-kandura-brown transition-all shadow-md hover:shadow-lg w-full sm:w-auto group/rate hover:-translate-y-0.5">
                        <Star className="w-4 h-4 text-kandura-gold group-hover/rate:rotate-45 transition-transform" /> {t('orders.card.rateBtn')}
                      </button>
                    )}
                  </div>
                </div>

                {/* Review Display (Testimonial Style) */}
                {hasReviewed && userReview && (
                  <div className="w-full mt-8 pt-6 border-t border-gray-100 animate-in fade-in">
                     <div className="flex items-start sm:items-center justify-between flex-col sm:flex-row gap-4 mb-4">
                         <div className="flex items-center gap-4">
                            <span className="text-xs font-bold text-gray-400 uppercase tracking-wider">{t('orders.review.title')}</span>
                            <div className="flex bg-white px-3 py-1.5 rounded-lg shadow-sm border border-gray-50" dir="ltr">
                              {[1, 2, 3, 4, 5].map(star => (
                                 <Star key={star} className={`w-4 h-4 ${userReview.rating >= star ? 'fill-kandura-gold text-kandura-gold' : 'text-gray-200'}`} />
                              ))}
                            </div>
                         </div>
                         <div className="flex items-center gap-1.5 text-kandura-brownDark bg-kandura-gold/10 border border-kandura-gold/20 px-3 py-1.5 rounded-lg text-xs font-bold">
                            <CheckCircle2 className="w-4 h-4 text-kandura-gold" /> {t('orders.review.saved')}
                         </div>
                     </div>

                     {commentText && (
                        <div className="relative bg-[#F5F0E8] p-5 rounded-2xl border border-white shadow-inner mt-2">
                           <MessageSquare className="absolute top-4 rtl:left-4 ltr:right-4 w-12 h-12 text-white/50 -rotate-12" strokeWidth={1} />
                           <p className="text-base text-kandura-brownDark leading-relaxed italic relative z-10 rtl:pr-4 ltr:pl-4 rtl:border-r-2 ltr:border-l-2 border-kandura-gold">
                              "{commentText}"
                           </p>
                        </div>
                     )}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}

      {selectedOrderForReview && (
          <ReviewModal
              order={selectedOrderForReview}
              onClose={() => setSelectedOrderForReview(null)}
              onSuccess={() => { setSelectedOrderForReview(null); showToast(t('orders.feedback.success')); fetchOrders(); }}
          />
      )}
    </div>
  );
};
