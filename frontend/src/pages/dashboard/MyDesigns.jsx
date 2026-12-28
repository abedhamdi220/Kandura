import React, { useState, useEffect } from 'react';
import { Loader2, Shirt, Plus, Trash2, ShoppingCart, Globe, Lock, Star, Sparkles } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { designService } from '../../services/api';
import { useCart } from '../../contexts/CartContext';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة
import { getLocalizedValue } from '../../utils/localizedValue';

// Modal التقييم - الزجاجي الفاخر
export const MyDesigns = () => {
  const { t, i18n } = useTranslation(); // 🚀 تعريف الترجمة للمكون الرئيسي
  const [designs, setDesigns] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isDeleting, setIsDeleting] = useState(null);
  const [feedbackMsg, setFeedbackMsg] = useState(null);
  const { addToCart } = useCart();
  const navigate = useNavigate();

  useEffect(() => { fetchDesigns(); }, []);

  const fetchDesigns = async () => {
    setIsLoading(true);
    try { const res = await designService.getDesigns(); setDesigns(res.data?.data || res.data || []); }
    catch (err) { console.error(err); } finally { setIsLoading(false); }
  };

  const showFeedback = (text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 3000);
  };

  const handleDelete = async (id) => {
    setIsDeleting(id);
    try {
      await designService.deleteDesign(id);
      setDesigns(designs.filter(d => d.id !== id));
      showFeedback(t('myDesigns.feedback.deleted'), 'success');
    } catch (error) { showFeedback(t('myDesigns.feedback.deleteError')); } finally { setIsDeleting(null); }
  };

  const handleTogglePublic = async (design) => {
    const updatedStatus = !design.is_public;
    setDesigns(designs.map(d => d.id === design.id ? { ...d, is_public: updatedStatus } : d));
    try {
      await designService.updateDesign(design.id, { is_public: updatedStatus });
      showFeedback(updatedStatus ? t('myDesigns.feedback.madePublic') : t('myDesigns.feedback.madePrivate'), 'success');
    } catch (error) {
      setDesigns(designs.map(d => d.id === design.id ? { ...d, is_public: !updatedStatus } : d));
      showFeedback(t('myDesigns.feedback.error'));
    }
  };

  const handleAddToCart = (design) => {
    addToCart({
      design_id: design.id,
      name: getLocalizedValue(design.name, i18n.resolvedLanguage || i18n.language),
      price: Number(design.total_price),
      displayDetails: `${t('myDesigns.card.sizePrefix')} ${design.size_code || design.size?.code || t('myDesigns.card.customSize')}`,
      quantity: 1,
      size_id: design.size_id || null,
      // The checkout API charges only explicitly selected options. Pass the same active options used in the displayed price.
      options: Array.isArray(design.options) ? design.options.map(option => Number(option.id)) : [],
      image: design.media?.[0]?.file_url || design.media?.[0]?.url || null,
    });
    showFeedback(t('myDesigns.feedback.addedToCart'), 'success');
  };

  return (
    <div className="space-y-10 animate-in fade-in duration-700 max-w-[1400px] mx-auto">

      {/* Toast Notification */}
      {feedbackMsg && (
        <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-8 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}>
          <Sparkles className="w-5 h-5" /> {feedbackMsg.text}
        </div>
      )}

      {/* Elegant Header section */}
      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 bg-white/80 backdrop-blur-xl rounded-[2.5rem] shadow-[0_10px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-10">
        <div>
          <h2 className="text-4xl font-serif font-bold text-kandura-brownDark mb-3">{t('myDesigns.header.title')}</h2>
          <p className="text-gray-500 font-light text-lg">{t('myDesigns.header.desc')}</p>
        </div>
        <button onClick={() => navigate('/builder')} className="bg-kandura-brownDark text-white px-8 py-5 rounded-2xl text-base font-bold flex items-center gap-3 hover:bg-kandura-brown transition-all shadow-lg hover:shadow-2xl hover:-translate-y-1 w-full sm:w-auto justify-center group">
          <Plus className="w-5 h-5 text-kandura-gold group-hover:rotate-90 transition-transform duration-300" /> {t('myDesigns.header.newDesignBtn')}
        </button>
      </div>

      {isLoading ? (
        // Luxury Skeleton Loaders matching the new tall cards
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
          {[1, 2, 3, 4].map(i => (
            <div key={i} className="bg-white rounded-[2.5rem] p-4 animate-pulse shadow-sm">
              <div className="w-full h-80 bg-[#F5F0E8] rounded-[2rem] mb-6"></div>
              <div className="px-4">
                <div className="h-4 bg-gray-100 rounded-lg w-1/4 mb-4"></div>
                <div className="h-6 bg-gray-100 rounded-lg w-3/4 mb-6"></div>
                <div className="h-14 bg-gray-50 rounded-2xl w-full"></div>
              </div>
            </div>
          ))}
        </div>
      ) : designs.length === 0 ? (
        <div className="bg-white rounded-[3rem] shadow-sm border border-gray-50 p-24 text-center flex flex-col items-center">
          <div className="w-32 h-32 bg-[#F5F0E8] rounded-full flex items-center justify-center mb-8 relative">
            <div className="absolute inset-0 border-2 border-dashed border-kandura-gold/30 rounded-full animate-[spin_20s_linear_infinite]"></div>
            <Shirt className="w-12 h-12 text-kandura-brownDark/40" strokeWidth={1} />
          </div>
          <h3 className="text-3xl font-serif font-bold text-kandura-brownDark mb-4">{t('myDesigns.empty.title')}</h3>
          <p className="text-gray-500 mb-10 font-light text-lg max-w-md leading-relaxed">{t('myDesigns.empty.desc')}</p>
          <button onClick={() => navigate('/builder')} className="bg-kandura-brownDark text-white px-10 py-5 rounded-2xl font-bold flex items-center gap-3 hover:bg-kandura-brown transition-all shadow-[0_15px_30px_-10px_rgba(42,26,23,0.5)] transform hover:-translate-y-1">
            {t('myDesigns.empty.startBtn')}
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
          {designs.map((design, idx) => {
            const designName = getLocalizedValue(design.name, i18n.resolvedLanguage || i18n.language);
            const sizeCode = design.size_code || design.size?.code;
            const sizeLabel = sizeCode || t('myDesigns.card.customSize');
            return (
              <div key={design.id} className="bg-white rounded-[2.5rem] border border-white shadow-[0_15px_30px_-10px_rgba(62,39,35,0.05)] hover:shadow-[0_30px_60px_-15px_rgba(212,175,55,0.15)] flex flex-col overflow-hidden group transition-all duration-700 animate-in fade-in slide-in-from-bottom-8 fill-mode-both hover:-translate-y-2" style={{ animationDelay: `${idx * 150}ms` }}>

                {/* Visual Header (Lookbook Format) */}
                <div className="relative w-full h-80 sm:h-96 bg-[#F5F0E8] overflow-hidden">

                  {/* Floating Actions Overlay */}
                  <div className="absolute top-5 w-full px-5 flex justify-between z-20">
                    <button onClick={() => handleTogglePublic(design)} className={`p-3 backdrop-blur-md rounded-2xl transition-all shadow-sm flex items-center gap-2 hover:scale-105 ${design.is_public ? 'bg-kandura-gold/90 text-white' : 'bg-white/80 text-gray-500 hover:text-kandura-brownDark'}`} title={design.is_public ? t('myDesigns.card.publicTooltip') : t('myDesigns.card.privateTooltip')}>
                      {design.is_public ? <Globe className="w-5 h-5" /> : <Lock className="w-5 h-5" />}
                    </button>

                    <div className="flex gap-2">
                       <button onClick={() => handleDelete(design.id)} disabled={isDeleting === design.id} className="p-3 bg-white/80 backdrop-blur-md hover:bg-red-50 text-gray-400 hover:text-red-500 rounded-2xl transition-all shadow-sm disabled:opacity-50 hover:scale-105" title={t('myDesigns.card.deleteTooltip')}>
                         {isDeleting === design.id ? <Loader2 className="w-5 h-5 animate-spin" /> : <Trash2 className="w-5 h-5" />}
                       </button>
                    </div>
                  </div>

                  {design.media?.length > 0 ? (
                    <img src={design.media[0].file_url || design.media[0].url} alt={designName} className="w-full h-full object-cover transition-transform group-hover:scale-110 duration-1000 ease-out" />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center bg-gradient-to-tr from-[#F5F0E8] to-white">
                       <Shirt className="w-32 h-32 text-kandura-brownDark/10" strokeWidth={1} />
                    </div>
                  )}

                  {/* Dark elegant gradient on hover */}
                  <div className="absolute inset-0 bg-gradient-to-t from-kandura-brownDark/80 via-black/10 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 z-10 pointer-events-none"></div>
                </div>

                {/* Details Section */}
                <div className="p-8 flex-1 flex flex-col bg-white relative z-20 -mt-6 rounded-t-[2.5rem]">
                  <div className="mb-6 flex-1">
                    <div className="flex justify-between items-start mb-3">
                      <span className="text-[10px] text-kandura-gold font-bold tracking-widest uppercase bg-kandura-gold/10 px-3 py-1.5 rounded-lg border border-kandura-gold/20">
                        {t('myDesigns.card.sizePrefix')} {sizeLabel}
                      </span>
                      {(design.reviews_avg_rating > 0 || design.average_rating > 0) && (
                        <div className="flex items-center gap-1.5 bg-[#FDFCFB] px-2 py-1 rounded-lg border border-gray-100">
                          <Star className="w-3.5 h-3.5 text-kandura-gold fill-current" />
                          <span className="font-bold text-kandura-brownDark text-xs">{Number(design.reviews_avg_rating || design.average_rating || 0).toFixed(1)}</span>
                        </div>
                      )}
                    </div>

                    <h3 className="font-serif font-bold text-kandura-brownDark text-2xl leading-tight mb-2 line-clamp-2">{designName}</h3>
                    <p className="text-xs text-gray-400 font-light">{design.created_at?.split(' ')[0]}</p>
                  </div>

                  {/* Pricing and Main Action */}
                  <div className="mt-auto pt-6 border-t border-gray-100 flex items-center justify-between">
                    <div>
                      <span className="text-[10px] text-gray-400 font-bold tracking-wider uppercase block mb-1">{t('myDesigns.card.investment')}</span>
                      <span className="font-serif font-bold text-2xl text-kandura-brownDark">{design.total_price} <span className="text-sm font-sans font-normal">{t('myDesigns.card.currency')}</span></span>
                    </div>

                    <button onClick={() => handleAddToCart(design)} className="w-14 h-14 bg-[#F5F0E8] rounded-2xl flex items-center justify-center text-kandura-brownDark hover:bg-kandura-brownDark hover:text-white transition-all duration-300 shadow-sm hover:shadow-[0_10px_20px_-10px_rgba(42,26,23,0.5)] group/cart hover:-translate-y-1">
                      <ShoppingCart className="w-6 h-6 group-hover/cart:scale-110 transition-transform" />
                    </button>
                  </div>
                </div>

              </div>
            );
          })}
        </div>
      )}

    </div>
  );
};
