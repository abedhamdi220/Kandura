import React, { useState, useEffect } from 'react';
import { MapPin, Plus, Edit2, Trash2, Loader2, Home, Check, X, Sparkles, ChevronRight } from 'lucide-react';
import { addressService, cityService } from '../../services/api';
import { FieldError } from '../../components/ui/FieldError';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة
import { getLocalizedValue } from '../../utils/localizedValue';

export const Addresses = () => {
  const { t, i18n } = useTranslation(); // 🚀 تعريف دالة الترجمة
  const [addresses, setAddresses] = useState([]);
  const [cities, setCities] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [feedbackMsg, setFeedbackMsg] = useState(null);

  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [editingId, setEditingId] = useState(null);
  const [errors, setErrors] = useState({});
  const [formData, setFormData] = useState({ city_id: '', street: '', house_number: '', is_default: false });

  useEffect(() => { fetchData(); }, []);

  const fetchData = async () => {
    setIsLoading(true);
    try {
      const [addrRes, cityRes] = await Promise.all([
        addressService.getAddresses(),
        cityService.getCities()
      ]);
      setAddresses(addrRes.data?.data || addrRes.data || []);
      setCities(cityRes.data?.data || cityRes.data || []);
    } catch (err) {
      showFeedback(t('addresses.feedback.fetchError'));
    } finally {
      setIsLoading(false);
    }
  };

  const showFeedback = (text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 4000);
  };

  const openModal = (address = null) => {
    if (address) {
      setEditingId(address.id);
      setFormData({
        city_id: address.city_id || address.city?.id || '',
        street: getLocalizedValue(address.street, i18n.resolvedLanguage || i18n.language),
        house_number: address.house_number || '',
        is_default: address.is_default || false
      });
    } else {
      setEditingId(null);
      setFormData({ city_id: cities[0]?.id || '', street: '', house_number: '', is_default: addresses.length === 0 });
    }
    setErrors({});
    setIsModalOpen(true);
  };

  const closeModal = () => {
    setIsModalOpen(false);
    setFormData({ city_id: '', street: '', house_number: '', is_default: false });
    setEditingId(null);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    setErrors({});

    const payload = {
      city_id: formData.city_id,
      street: { ar: formData.street, en: formData.street },
      house_number: formData.house_number,
      is_default: formData.is_default
    };

    try {
      if (editingId) {
        await addressService.updateAddress(editingId, payload);
        showFeedback(t('addresses.feedback.updateSuccess'), 'success');
      } else {
        await addressService.createAddress(payload);
        showFeedback(t('addresses.feedback.addSuccess'), 'success');
      }
      closeModal();
      fetchData();
    } catch (err) {
      if (err.status === 422) setErrors(err.errors);
      else showFeedback(err.message || t('addresses.feedback.saveError'));
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleDelete = async (id) => {
    if (!window.confirm(t('addresses.feedback.confirmDelete'))) return;
    try {
      await addressService.deleteAddress(id);
      setAddresses(addresses.filter(a => a.id !== id));
      showFeedback(t('addresses.feedback.deleteSuccess'), 'success');
    } catch (err) { showFeedback(t('addresses.feedback.deleteError')); }
  };

  const getCityName = (address) => {
    if (address.city) return getLocalizedValue(address.city.name, i18n.resolvedLanguage || i18n.language) || t('addresses.common.unspecified');
    const city = cities.find(c => c.id === Number(address.city_id));
    return getLocalizedValue(city?.name, i18n.resolvedLanguage || i18n.language) || t('addresses.common.unspecified');
  };

  const getStreetName = (street) => getLocalizedValue(street, i18n.resolvedLanguage || i18n.language);

  return (
    <div className="space-y-10 animate-in fade-in duration-700 max-w-[1200px] mx-auto">

      {/* Toast Notification */}
      {feedbackMsg && (
        <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-8 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}>
          <Sparkles className="w-5 h-5" /> {feedbackMsg.text}
        </div>
      )}

      {/* Luxury Header */}
      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 bg-white/80 backdrop-blur-xl rounded-[2.5rem] shadow-[0_10px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-8 sm:p-10">
        <div>
          <h2 className="text-3xl font-serif font-bold text-kandura-brownDark mb-2">{t('addresses.header.title')}</h2>
          <p className="text-gray-500 font-light text-lg">{t('addresses.header.desc')}</p>
        </div>
        <button onClick={() => openModal()} className="bg-kandura-brownDark text-white px-8 py-4 rounded-2xl text-sm font-bold flex items-center gap-3 hover:bg-kandura-brown transition-all shadow-lg hover:shadow-xl hover:-translate-y-1 w-full sm:w-auto justify-center group">
          <Plus className="w-5 h-5 text-kandura-gold group-hover:rotate-90 transition-transform duration-300" /> {t('addresses.header.addBtn')}
        </button>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
          {[1, 2].map(i => <div key={i} className="h-56 bg-white rounded-[2.5rem] border border-gray-50 shadow-sm animate-pulse"></div>)}
        </div>
      ) : addresses.length === 0 ? (
        <div className="bg-white rounded-[3rem] shadow-sm border border-gray-50 p-24 text-center flex flex-col items-center">
          <div className="w-28 h-28 bg-[#F5F0E8] rounded-full flex items-center justify-center mb-8 relative">
            <div className="absolute inset-0 border-2 border-dashed border-kandura-gold/30 rounded-full animate-[spin_20s_linear_infinite]"></div>
            <Home className="w-10 h-10 text-kandura-brownDark/40" strokeWidth={1} />
          </div>
          <h3 className="text-3xl font-serif font-bold text-kandura-brownDark mb-4">{t('addresses.empty.title')}</h3>
          <p className="text-gray-500 mb-10 font-light text-lg max-w-md leading-relaxed">{t('addresses.empty.desc')}</p>
          <button onClick={() => openModal()} className="bg-[#FDFCFB] text-kandura-brownDark border border-gray-100 px-10 py-4 rounded-2xl font-bold hover:border-kandura-gold/30 hover:bg-white transition-all shadow-sm flex items-center gap-3">
            {t('addresses.empty.addBtn')} <Plus className="w-5 h-5 text-kandura-gold" />
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
          {addresses.map((address, idx) => (
            <div key={address.id} className={`relative bg-white p-8 sm:p-10 rounded-[2.5rem] border-2 transition-all duration-500 group overflow-hidden animate-in fade-in slide-in-from-bottom-8 fill-mode-both hover:-translate-y-1 ${address.is_default ? 'border-kandura-gold/30 shadow-[0_20px_40px_-15px_rgba(212,175,55,0.15)]' : 'border-transparent shadow-[0_15px_30px_-10px_rgba(62,39,35,0.05)] hover:border-gray-100'}`} style={{ animationDelay: `${idx * 150}ms` }}>

              {/* Default Badge - Vertical Ribbon */}
              {address.is_default && (
                <div className="absolute right-0 top-1/2 -translate-y-1/2 w-1.5 h-16 bg-gradient-to-b from-kandura-gold to-kandura-goldDark rounded-l-full shadow-sm"></div>
              )}

              <div className="flex justify-between items-start mb-8">
                <div className="flex items-center gap-5">
                  <div className={`w-14 h-14 rounded-2xl flex items-center justify-center shrink-0 shadow-inner ${address.is_default ? 'bg-kandura-brownDark text-kandura-gold' : 'bg-[#F5F0E8] text-kandura-brownDark'}`}>
                    <MapPin className="w-6 h-6" strokeWidth={1.5} />
                  </div>
                  <div>
                    <h3 className="font-serif font-bold text-2xl text-kandura-brownDark leading-tight">{getCityName(address)}</h3>
                    {address.is_default && <span className="text-[10px] font-bold text-kandura-gold uppercase tracking-wider mt-1 block">{t('addresses.card.defaultBadge')}</span>}
                  </div>
                </div>
              </div>

              <div className="mb-10 pl-4 border-l-2 border-gray-50">
                <p className="text-gray-500 font-medium leading-relaxed text-lg mb-2">{getStreetName(address.street)}</p>
                {address.house_number && (
                  <p className="text-gray-400 text-sm font-bold tracking-wider">{t('addresses.card.houseNumber')} <span className="text-kandura-brownDark">{address.house_number}</span></p>
                )}
              </div>

              <div className="flex items-center justify-end gap-3 pt-6 border-t border-gray-50">
                <button onClick={() => openModal(address)} className="px-6 py-3 text-gray-500 hover:text-kandura-brownDark hover:bg-[#FDFCFB] border border-transparent hover:border-gray-100 rounded-xl transition-all font-bold text-sm flex items-center gap-2">
                  <Edit2 className="w-4 h-4" /> {t('addresses.card.editBtn')}
                </button>
                <button onClick={() => handleDelete(address.id)} className="p-3 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all" title={t('addresses.card.deleteTooltip')}>
                  <Trash2 className="w-5 h-5" />
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Luxury Modal */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-kandura-brownDark/60 backdrop-blur-md animate-in fade-in duration-300">
          <div className="bg-white rounded-[2.5rem] shadow-[0_20px_60px_-15px_rgba(0,0,0,0.3)] w-full max-w-lg overflow-hidden animate-in zoom-in-95 relative border border-white/20">
            <div className="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-kandura-gold to-kandura-goldDark"></div>

            <div className="flex justify-between items-center p-8 pb-4">
              <h3 className="font-serif font-bold text-2xl text-kandura-brownDark">{editingId ? t('addresses.modal.editTitle') : t('addresses.modal.addTitle')}</h3>
              <button onClick={closeModal} className="p-2 bg-gray-50 hover:bg-gray-100 rounded-full text-gray-400 transition-colors">
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-8 space-y-6">
              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">{t('addresses.modal.cityLabel')} <span className="text-kandura-gold">*</span></label>
                <div className="relative">
                  <select
                    className="w-full p-4 rounded-2xl border-2 border-white bg-[#FDFCFB] outline-none focus:border-kandura-gold/50 appearance-none font-bold text-kandura-brownDark shadow-sm transition-all cursor-pointer"
                    value={formData.city_id}
                    onChange={e => setFormData({ ...formData, city_id: e.target.value })}
                  >
                    <option value="" disabled>{t('addresses.modal.cityPlaceholder')}</option>
                    {cities.map(city => <option key={city.id} value={city.id}>{getLocalizedValue(city.name, i18n.resolvedLanguage || i18n.language)}</option>)}
                  </select>
                  <ChevronRight className="absolute left-5 top-1/2 -translate-y-1/2 w-5 h-5 text-kandura-gold rotate-90 pointer-events-none" />
                </div>
                <FieldError error={errors.city_id} />
              </div>

              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">{t('addresses.modal.streetLabel')} <span className="text-kandura-gold">*</span></label>
                <textarea
                  className="w-full p-5 rounded-2xl border-2 border-white bg-[#FDFCFB] outline-none focus:border-kandura-gold/50 resize-none font-bold text-kandura-brownDark shadow-sm transition-all placeholder:text-gray-300 placeholder:font-normal"
                  rows="3"
                  placeholder={t('addresses.modal.streetPlaceholder')}
                  value={formData.street}
                  onChange={e => setFormData({ ...formData, street: e.target.value })}
                ></textarea>
                <FieldError error={errors['street.ar'] || errors.street} />
              </div>

              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">{t('addresses.modal.houseNumberLabel')} <span className="text-kandura-gold">*</span></label>
                <input
                  type="text"
                  className="w-full p-4 rounded-2xl border-2 border-white bg-[#FDFCFB] outline-none focus:border-kandura-gold/50 font-bold text-kandura-brownDark shadow-sm transition-all placeholder:text-gray-300 placeholder:font-normal"
                  placeholder={t('addresses.modal.houseNumberPlaceholder')}
                  value={formData.house_number}
                  onChange={e => setFormData({ ...formData, house_number: e.target.value })}
                />
                <FieldError error={errors.house_number} />
              </div>

              <div className="flex items-center gap-4 bg-[#F5F0E8] p-5 rounded-2xl shadow-inner mt-4">
                <div className="relative flex items-center">
                  <input
                    type="checkbox"
                    id="is_default"
                    className="peer sr-only"
                    checked={formData.is_default}
                    onChange={e => setFormData({ ...formData, is_default: e.target.checked })}
                  />
                  <div className="w-6 h-6 border-2 border-gray-300 rounded-lg transition-colors peer-checked:bg-kandura-gold peer-checked:border-kandura-gold flex items-center justify-center bg-white">
                    <Check className="w-4 h-4 text-white opacity-0 peer-checked:opacity-100 transition-opacity" strokeWidth={3} />
                  </div>
                </div>
                <label htmlFor="is_default" className="text-sm font-bold text-kandura-brownDark cursor-pointer select-none">
                  {t('addresses.modal.setDefault')}
                </label>
              </div>

              <div className="pt-6 border-t border-gray-50">
                <button
                  type="submit"
                  disabled={isSubmitting || !formData.city_id || !formData.street.trim() || !formData.house_number.trim()}
                  className="w-full bg-kandura-brownDark text-white py-4 rounded-2xl font-bold text-lg flex justify-center items-center gap-3 hover:bg-kandura-brown transition-all shadow-lg hover:shadow-xl hover:-translate-y-1 disabled:opacity-50 disabled:transform-none"
                >
                  {isSubmitting ? <Loader2 className="w-6 h-6 animate-spin text-kandura-gold" /> : t('addresses.modal.submitBtn')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
