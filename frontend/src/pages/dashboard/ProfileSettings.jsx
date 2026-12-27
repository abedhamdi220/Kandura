import React, { useState, useEffect, useRef } from 'react';
import { User, Phone, Lock, Loader2, CheckCircle2, Shield, Camera, X, Sparkles } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { profileService } from '../../services/api';
import { FieldError } from '../../components/ui/FieldError';
import { useTranslation } from 'react-i18next';

export const Profile = () => {
  const { user, fetchUserProfile } = useAuth();
  const fileInputRef = useRef(null);
  const { t } = useTranslation();

  const [formData, setFormData] = useState({
    name: '',
    phone: '',
    password: '',
    profile_image: undefined
  });

  const [previewImage, setPreviewImage] = useState(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errors, setErrors] = useState({});
  const [feedbackMsg, setFeedbackMsg] = useState(null);

  useEffect(() => {
    if (user) {
      setFormData(prev => ({
        ...prev,
        name: typeof user.name === 'object' ? (user.name?.ar || user.name?.en || '') : (user.name || ''),
        phone: user.phone || '',
        password: '',
        profile_image: undefined
      }));
      setPreviewImage(user.avatar && !user.avatar.includes('ui-avatars') ? user.avatar : null);
    }
  }, [user]);

  const showFeedback = (text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 4000);
  };

  const handleImageChange = (e) => {
    const file = e.target.files[0];
    if (file) {
      if (file.size > 2 * 1024 * 1024) {
        showFeedback(t('profile.feedback.imageSizeError', 'عذراً، حجم الصورة يجب أن لا يتجاوز 2 ميغابايت.'), 'error');
        return;
      }
      setFormData(prev => ({ ...prev, profile_image: file }));
      setPreviewImage(URL.createObjectURL(file));
    }
  };

  const handleRemoveImage = (e) => {
    e.stopPropagation();
    setFormData(prev => ({ ...prev, profile_image: null }));
    setPreviewImage(null);
    if (fileInputRef.current) fileInputRef.current.value = '';
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    setErrors({});

    try {
      const payload = {
        name: formData.name,
        phone: formData.phone,
        ...(formData.password ? { password: formData.password } : {})
      };

      if (formData.profile_image !== undefined) {
         payload.profile_image = formData.profile_image;
      }

      await profileService.updateProfile(payload);
      await fetchUserProfile();

      showFeedback(t('profile.feedback.updateSuccess', 'تم تحديث بيانات هويتك بنجاح!'), 'success');
      setFormData(prev => ({ ...prev, password: '', profile_image: undefined }));
    } catch (err) {
      if (err.status === 422) setErrors(err.errors);
      else showFeedback(err.message || t('profile.feedback.updateError', 'حدث خطأ أثناء تحديث البيانات'));
    } finally {
      setIsSubmitting(false);
    }
  };

  // حقل إدخال فاخر (Pristine Input)
  const LuxuryInput = ({ icon: Icon, label, ...props }) => (
    <div className="relative group">
      <div className="absolute right-4 top-[55%] -translate-y-1/2 text-gray-400 group-focus-within:text-kandura-gold transition-colors duration-300 z-10">
        <Icon className="w-5 h-5" strokeWidth={1.5} />
      </div>
      <label className="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 px-1">{label}</label>
      <input
        {...props}
        className={`
          w-full bg-[#FDFCFB] hover:bg-white border-2 border-transparent hover:border-gray-100
          focus:bg-white focus:border-kandura-gold/30 focus:shadow-[0_4px_20px_-5px_rgba(212,175,55,0.15)]
          py-4 pr-12 pl-4 rounded-2xl outline-none transition-all duration-300
          text-kandura-brownDark font-bold text-lg placeholder:text-gray-300 placeholder:font-normal
          ${props.className || ''}
        `}
      />
    </div>
  );

  return (
    <div className="space-y-8 animate-in fade-in duration-700 max-w-[1000px] mx-auto">

      {/* Toast Notification */}
      {feedbackMsg && (
        <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-6 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}>
          <Sparkles className="w-4 h-4" /> {feedbackMsg.text}
        </div>
      )}

      {/* Membership Card Style Profile Wrapper */}
      <div className="bg-white/80 backdrop-blur-xl rounded-[3rem] shadow-[0_15px_40px_-15px_rgba(62,39,35,0.05)] border border-white overflow-hidden">

        {/* Luxury Banner Cover */}
        <div className="h-48 w-full relative bg-kandura-brownDark overflow-hidden">
           <div className="absolute inset-0 opacity-20 bg-[radial-gradient(circle_at_bottom_right,_var(--tw-gradient-stops))] from-kandura-gold via-transparent to-transparent"></div>
           {/* Fabric Texture Overlay */}
           <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/woven-light.png')] opacity-10 mix-blend-overlay"></div>
        </div>

        <div className="px-8 sm:px-12 pb-12">
          {/* Avatar Section - Half overlapping the banner */}
          <div className="relative -mt-20 mb-10 flex flex-col sm:flex-row items-center sm:items-end gap-6 sm:gap-8">
            <div className="relative z-10">
              <div
                onClick={() => fileInputRef.current?.click()}
                className="w-36 h-36 rounded-full bg-[#F5F0E8] flex items-center justify-center border-8 border-white shadow-[0_20px_40px_-10px_rgba(0,0,0,0.15)] relative group cursor-pointer overflow-hidden transition-transform duration-300 hover:scale-105"
              >
                {previewImage ? (
                  <img src={previewImage} alt="Avatar" className="w-full h-full object-cover" />
                ) : (
                  <User className="w-14 h-14 text-kandura-brownDark/20" strokeWidth={1} />
                )}
                {/* Elegant Hover Overlay */}
                <div className="absolute inset-0 bg-kandura-brownDark/40 backdrop-blur-sm flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                  <Camera className="w-8 h-8 text-white mb-1" strokeWidth={1.5} />
                  <span className="text-[10px] text-white font-bold tracking-wider uppercase">{t('profile.changeImage', 'تغيير الصورة')}</span>
                </div>
              </div>

              {previewImage && (
                <button
                  type="button"
                  onClick={handleRemoveImage}
                  className="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 shadow-lg hover:bg-red-600 hover:scale-110 transition-all border-2 border-white z-20"
                  title={t('profile.removeImage', 'إزالة الصورة')}
                >
                  <X className="w-4 h-4" strokeWidth={2.5} />
                </button>
              )}

              <input
                type="file"
                ref={fileInputRef}
                onChange={handleImageChange}
                accept="image/jpeg,image/png,image/jpg,image/webp"
                className="hidden"
              />
            </div>

            <div className="text-center sm:text-start pb-2">
              <h2 className="text-4xl font-serif font-bold text-kandura-brownDark mb-1 tracking-tight">{t('profile.title', 'هويتك الرقمية')}</h2>
              <p className="text-gray-500 font-light text-lg">{t('profile.subtitle', 'تحكم بتفاصيل عضويتك الخاصة.')}</p>
            </div>
          </div>

          <form onSubmit={handleSubmit} className="space-y-10 animate-in fade-in slide-in-from-bottom-8 duration-700 delay-200 fill-mode-both">

            {/* Personal Info Grid */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
              <div className="space-y-1">
                <LuxuryInput
                  icon={User}
                  label={t('profile.fields.displayName', 'الاسم المعروض')}
                  value={formData.name}
                  onChange={e => setFormData({ ...formData, name: e.target.value })}
                  placeholder={t('profile.placeholders.displayName', 'كيف تفضل أن نناديك؟')}
                />
                <FieldError error={errors['name.ar'] || errors['name']} />
              </div>

              <div className="space-y-1">
                <LuxuryInput
                  icon={Phone}
                  label={t('profile.fields.phone', 'رقم التواصل')}
                  dir="ltr"
                  className="text-start"
                  value={formData.phone}
                  onChange={e => setFormData({ ...formData, phone: e.target.value })}
                  placeholder="0500000000"
                />
                <FieldError error={errors['phone']} />
              </div>
            </div>

            <div className="w-full h-px bg-gradient-to-r from-transparent via-gray-100 to-transparent my-6"></div>

            {/* Security Section (Safe Box Style) */}
            <div className="bg-[#F5F0E8] p-8 sm:p-10 rounded-[2rem] border border-white shadow-inner relative overflow-hidden group">
              {/* Decorative Shield Watermark */}
              <Shield className={`absolute ${document.dir === 'rtl' ? '-left-10' : '-right-10'} -bottom-10 w-48 h-48 text-kandura-brownDark/[0.03] -rotate-12 pointer-events-none transition-transform duration-700 group-hover:rotate-0 group-hover:scale-110`} />

              <div className="relative z-10 max-w-lg">
                <div className="flex items-center gap-3 mb-6">
                  <div className="w-10 h-10 rounded-xl bg-white shadow-sm flex items-center justify-center">
                    <Shield className="w-5 h-5 text-kandura-gold" strokeWidth={1.5} />
                  </div>
                  <div>
                    <h3 className="text-xl font-serif font-bold text-kandura-brownDark">{t('profile.security.title', 'مفتاح الأمان')}</h3>
                    <p className="text-xs text-gray-500 font-medium tracking-wide">{t('profile.security.subtitle', 'اترك الحقل فارغاً للاحتفاظ برمزك الحالي.')}</p>
                  </div>
                </div>

                <div className="space-y-1">
                  <LuxuryInput
                    icon={Lock}
                    label={t('profile.fields.newPassword', 'كلمة المرور الجديدة')}
                    type="password"
                    value={formData.password}
                    onChange={e => setFormData({ ...formData, password: e.target.value })}
                    placeholder="••••••••"
                  />
                  <FieldError error={errors['password']} />
                </div>
              </div>
            </div>

            {/* Action Area */}
            <div className="flex justify-end pt-4">
              <button
                type="submit"
                disabled={isSubmitting}
                className="w-full sm:w-auto px-10 py-4 rounded-2xl bg-kandura-brownDark text-white font-bold text-lg hover:bg-kandura-brown transition-all shadow-[0_15px_30px_-10px_rgba(42,26,23,0.5)] disabled:opacity-50 flex items-center justify-center gap-3 group transform hover:-translate-y-1"
              >
                {isSubmitting ? (
                  <Loader2 className="w-6 h-6 animate-spin text-kandura-gold" />
                ) : (
                  <>{t('profile.submitBtn', 'اعتماد الهوية')} <CheckCircle2 className="w-5 h-5 text-kandura-gold group-hover:scale-110 transition-transform" strokeWidth={2.5} /></>
                )}
              </button>
            </div>
          </form>

        </div>
      </div>
    </div>
  );
};
