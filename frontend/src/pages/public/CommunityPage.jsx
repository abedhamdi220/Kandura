import React, { useState, useEffect } from 'react';
import { Globe, Scissors, X, ShoppingCart, Heart, Star, Shirt, MessageSquare, Sparkles } from 'lucide-react';
import { useNavigate, useLocation } from 'react-router-dom';
import { designService, reviewService, sizeService } from '../../services/api';
import { useCart } from '../../contexts/CartContext';
import { useAuth } from '../../contexts/AuthContext';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة
import { getLocalizedValue } from '../../utils/localizedValue';



const getCommentText = (commentData) => {
  try { return typeof commentData === 'string' ? JSON.parse(commentData).ar || commentData : commentData.ar || String(commentData); } catch (e) { return String(commentData); }
};

export const CommunityPage = () => {
  const { t, i18n } = useTranslation(); // 🚀 تعريف دالة الترجمة
  const [designs, setDesigns] = useState([]);
  const [sizes, setSizes] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const navigate = useNavigate();
  const location = useLocation();
  const { isAuthenticated } = useAuth();
  const { addToCart } = useCart();

  const [selectedDesign, setSelectedDesign] = useState(null);
  const [selectedSize, setSelectedSize] = useState(null);
  const [newName, setNewName] = useState('');
  const [isCloning, setIsCloning] = useState(false);
  const [feedbackMsg, setFeedbackMsg] = useState(null);

  useEffect(() => {
    let isActive = true;

    Promise.allSettled([
      designService.getShowcaseDesigns(),
      sizeService.getSizes(),
    ]).then(([designResult, sizeResult]) => {
      if (!isActive) return;

      if (designResult.status === 'fulfilled') {
        const data = designResult.value.data;
        setDesigns(Array.isArray(data) ? data : (data?.data || []));
      } else {
        setDesigns([]);
      }

      if (sizeResult.status === 'fulfilled') {
        const data = sizeResult.value.data;
        setSizes(Array.isArray(data) ? data : (data?.data || []));
      } else {
        setSizes([]);
      }
    }).finally(() => {
      if (isActive) setIsLoading(false);
    });

    return () => { isActive = false; };
  }, []);

  const showFeedback = (text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 3000);
  };

  const handleProtectedAction = (actionType, design) => {
    if (!isAuthenticated) { navigate('/login', { state: { from: location } }); return; }
    if (actionType === 'clone') {
      setSelectedDesign(design);
      setSelectedSize(null);
      setNewName(t('community.clonePrefix', { name: getLocalizedValue(design.name, i18n.resolvedLanguage || i18n.language) })); // 🚀 ترجمة متغيرة
    }
    else if (actionType === 'favorite') {
      showFeedback(t('community.feedback.favoriteSuccess'), 'success');
    }
  };

  const handleCloneAndOrder = async () => {
    if (!selectedSize || !newName.trim()) { showFeedback(t('community.feedback.missingSelection')); return; }
    setIsCloning(true);
    try {
      const payload = { size_id: selectedSize.id, name: newName };
      const res = await designService.cloneDesign(selectedDesign.id, payload);
      const clonedDesign = res.data;
      if (!clonedDesign?.id) {
        throw new Error('The API did not return the cloned design.');
      }

      addToCart({
        design_id: clonedDesign.id,
        name: getLocalizedValue(clonedDesign.name, i18n.resolvedLanguage || i18n.language) || newName,
        price: Number(clonedDesign.total_price ?? clonedDesign.price?.amount ?? selectedDesign.total_price),
        displayDetails: t('community.displayDetails', { name: getLocalizedValue(selectedDesign.name, i18n.resolvedLanguage || i18n.language) }), // 🚀 ترجمة متغيرة
        quantity: 1,
        size_id: selectedSize.id,
        options: Array.isArray(clonedDesign.options) ? clonedDesign.options.map(opt => opt.id) : [],
        image: clonedDesign.media?.[0]?.file_url || clonedDesign.media?.[0]?.url || null,
      });
      showFeedback(t('community.feedback.cloneSuccess'), 'success');
      setSelectedDesign(null);
    } catch (err) { showFeedback(t('community.feedback.error')); } finally { setIsCloning(false); }
  };

  return (
    <div className="w-full max-w-[1400px] mx-auto px-6 lg:px-12 py-12 relative font-sans">
      {/* Toast Notification */}
      {feedbackMsg && (
        <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-6 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}>
          <Sparkles className="w-4 h-4" /> {feedbackMsg.text}
        </div>
      )}

      {/* Header */}
      <div className="text-center max-w-3xl mx-auto mb-20 animate-in fade-in slide-in-from-bottom-4 duration-700">
        <h1 className="text-4xl md:text-5xl font-serif font-bold text-kandura-brownDark mb-6">{t('community.header.title')}</h1>
        <p className="text-lg text-gray-500 font-light">{t('community.header.desc')}</p>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-10">
          {[1, 2, 3, 4, 5, 6].map(i => (
            <div key={i} className="bg-white rounded-[2.5rem] p-4 animate-pulse">
              <div className="w-full h-72 bg-[#F5F0E8] rounded-[2rem] mb-6"></div>
              <div className="h-6 bg-gray-100 rounded-lg w-3/4 mb-4"></div>
              <div className="h-4 bg-gray-100 rounded-lg w-1/4 mb-8"></div>
              <div className="h-12 bg-gray-50 rounded-2xl w-full"></div>
            </div>
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-10">
          {designs.map((design, idx) => {
            const designName = getLocalizedValue(design.name, i18n.resolvedLanguage || i18n.language);
            const reviews = Array.isArray(design.reviews) ? design.reviews.filter(r => r.comment) : [];
            return (
              <div key={design.id} className="bg-white rounded-[2.5rem] border border-white shadow-[0_15px_30px_-10px_rgba(62,39,35,0.05)] hover:shadow-[0_30px_60px_-15px_rgba(212,175,55,0.15)] hover:-translate-y-2 transition-all duration-500 flex flex-col overflow-hidden group animate-in fade-in slide-in-from-bottom-8 fill-mode-both" style={{ animationDelay: `${idx * 150}ms` }}>

                <div className="relative w-full h-80 bg-[#F5F0E8] overflow-hidden">
                  <div className="absolute top-4 w-full px-4 flex justify-between z-10">
                    <button onClick={() => handleProtectedAction('favorite', design)} className="p-3 bg-white/80 backdrop-blur-md hover:bg-white text-gray-400 hover:text-red-500 rounded-full transition-all shadow-sm hover:scale-110">
                      <Heart className="w-5 h-5" />
                    </button>
                  </div>
                  {design.media?.length > 0 ? (
                    <img src={design.media[0].file_url || design.media[0].url} alt={designName} className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out" />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center bg-gradient-to-tr from-[#F5F0E8] to-white"><Shirt className="w-24 h-24 text-kandura-brownDark/5" strokeWidth={1} /></div>
                  )}
                  {/* Subtle overlay gradient on hover */}
                  <div className="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                </div>

                <div className="p-8 flex-1 flex flex-col bg-white relative z-20 -mt-6 rounded-t-[2.5rem]">
                  <div className="mb-6">
                    <h3 className="font-serif font-bold text-kandura-brownDark text-2xl leading-tight mb-3 line-clamp-2">{designName}</h3>
                    <div className="flex items-center gap-2">
                      <Star className="w-4 h-4 text-kandura-gold fill-current" />
                      <span className="font-bold text-kandura-brownDark">{Number(design.average_rating || 0).toFixed(1)}</span>
                    </div>
                  </div>

                  <div className="mt-auto pt-6 border-t border-gray-100 flex items-center justify-between">
                    <div>
                      <span className="block text-xs text-gray-400 mb-1">{t('community.card.price')}</span>
                      <span className="font-bold text-2xl text-kandura-brownDark">{design.total_price} <span className="text-sm font-normal">{t('community.card.currency')}</span></span>
                    </div>
                    <button onClick={() => handleProtectedAction('clone', design)} className="px-6 py-3.5 bg-[#FDFCFB] border border-gray-100 text-kandura-brownDark font-bold rounded-2xl hover:bg-kandura-brownDark hover:border-kandura-brownDark hover:text-white transition-all duration-300 flex items-center gap-2 shadow-sm hover:shadow-xl group/btn">
                      {t('community.card.useBtn')} <Scissors className="w-4 h-4 text-kandura-gold group-hover/btn:text-white transition-colors" />
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Advanced Tailor Modal */}
      {selectedDesign && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-kandura-brownDark/60 backdrop-blur-lg animate-in fade-in duration-300">
          <div className="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg overflow-hidden animate-in zoom-in-95 duration-500 border border-white/20 relative">
            <div className="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-kandura-gold to-kandura-goldDark"></div>

            <div className="flex justify-between items-center p-8 pb-4">
              <h3 className="font-serif font-bold text-2xl text-kandura-brownDark">{t('community.modal.title')}</h3>
              <button onClick={() => setSelectedDesign(null)} className="p-3 bg-gray-50 hover:bg-red-50 text-gray-400 hover:text-red-500 rounded-full transition-colors">
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="p-8 space-y-8">
              {/* Tailor Tape Style Size Selection */}
              <div>
                <label className="block text-sm font-bold text-kandura-brownDark mb-4 flex items-center gap-2">
                  <Scissors className="w-4 h-4 text-kandura-gold" /> {t('community.modal.chooseSize')}
                </label>
                <div className="flex bg-[#FDFCFB] border border-gray-200 rounded-2xl overflow-hidden p-1 shadow-inner">
                  {sizes.map((size, index) => (
                    <button key={size.id} onClick={() => setSelectedSize(size)} className={`flex-1 py-3 transition-all duration-300 flex flex-col items-center justify-center relative ${selectedSize?.id === size.id ? 'bg-kandura-brownDark text-white shadow-md rounded-xl scale-105 z-10' : 'text-gray-500 hover:bg-gray-50'}`}>
                      {/* Measure marks purely visual */}
                      {index !== 0 && <div className="absolute left-0 top-1/4 h-1/2 w-px bg-gray-200"></div>}
                      <span className="font-bold text-lg" dir="ltr">{size.code}</span>
                    </button>
                  ))}
                </div>
                {selectedSize && <p className="text-center text-xs font-bold text-kandura-gold mt-3 animate-in fade-in">{t('community.modal.selectedSize')}: {t(`community.sizes.${selectedSize.code}`, { defaultValue: getLocalizedValue(selectedSize.name, i18n.resolvedLanguage || i18n.language) || selectedSize.code })}</p>}
              </div>

              <div>
                <label className="block text-sm font-bold text-kandura-brownDark mb-3">{t('community.modal.pieceName')}</label>
                <input type="text" className="w-full px-5 py-4 rounded-2xl border-2 border-gray-100 bg-[#FDFCFB] outline-none focus:bg-white focus:border-kandura-gold/50 transition-all text-kandura-brownDark font-bold placeholder:text-gray-300 placeholder:font-normal" value={newName} onChange={e => setNewName(e.target.value)} placeholder={t('community.modal.namePlaceholder')} />
              </div>
            </div>

            <div className="p-8 bg-[#F5F0E8] flex justify-between items-center">
              <div>
                <span className="text-xs text-gray-500 block mb-1 uppercase font-bold">{t('community.modal.total')}</span>
                <span className="font-serif font-bold text-3xl text-kandura-brownDark">{selectedDesign.total_price} <span className="text-base font-sans">{t('community.card.currency')}</span></span>
              </div>
              <button onClick={handleCloneAndOrder} disabled={isCloning || !selectedSize || !newName.trim()} className="px-8 py-4 bg-kandura-brownDark text-white font-bold rounded-2xl flex items-center gap-3 hover:bg-kandura-brown transition-all shadow-[0_10px_20px_-10px_rgba(42,26,23,0.6)] disabled:opacity-50 hover:-translate-y-1">
                {isCloning ? <Loader2 className="w-5 h-5 animate-spin text-kandura-gold" /> : <ShoppingCart className="w-5 h-5 text-kandura-gold" />}
                {t('community.modal.addToCart')}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
