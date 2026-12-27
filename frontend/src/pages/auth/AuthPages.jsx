import React, { useState } from 'react';
import { Phone, Lock, Loader2, ArrowLeft, User, Sparkles } from 'lucide-react';
import { Link, useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { FieldError } from '../../components/ui/FieldError';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة

// --- Components ---

// 1. حاوية مستوحاة من انسيابية ونقاء الكندورة الإماراتية
const KanduraLayout = ({ children, title, subtitle }) => (
  <div className="min-h-screen w-full flex items-center justify-center bg-[#F5F0E8] p-4 sm:p-8 relative overflow-hidden font-sans fade-in" dir="rtl">

    {/* خلفية تجريدية هندسية خفيفة جداً تعطي إحساساً بملمس القماش الفاخر */}
    <div className="absolute inset-0 opacity-20 pointer-events-none">
      <div className="absolute top-[-10%] right-[-5%] w-[500px] h-[500px] rounded-full bg-kandura-gold blur-[120px]"></div>
      <div className="absolute bottom-[-10%] left-[-5%] w-[400px] h-[400px] rounded-full bg-kandura-brown blur-[100px]"></div>
    </div>

    {/* البطاقة الرئيسية (The Pristine Canvas) */}
    <div className="relative w-full max-w-[480px] z-10 group">

      {/* ظل خلفي ناعم يمثل طبقات القماش (مثل البشت فوق الكندورة) */}
      <div className="absolute inset-0 bg-kandura-brownDark rounded-[2.5rem] rotate-1 scale-[1.02] opacity-5 transition-transform duration-700 ease-out group-hover:rotate-2 group-hover:scale-[1.03]"></div>

      <div className="relative bg-white px-8 py-12 sm:px-12 sm:py-16 rounded-[2.5rem] shadow-[0_30px_60px_-15px_rgba(62,39,35,0.08)] border border-white/50 backdrop-blur-sm">

        {/* إيحاء "الفروخة/الطربوش" المتدلي من الياقة */}
        <div className="absolute top-0 left-1/2 -translate-x-1/2 flex flex-col items-center">
          <div className="w-0.5 h-12 bg-gradient-to-b from-kandura-gold/10 via-kandura-gold/50 to-kandura-gold"></div>
          <div className="w-2 h-2 rounded-full bg-kandura-gold shadow-[0_0_10px_rgba(212,175,55,0.5)]"></div>
        </div>

        {/* الترويسة */}
        <div className="text-center space-y-3 mb-10 mt-4">
          <h1 className="text-3xl sm:text-4xl font-serif font-bold text-kandura-brownDark tracking-tight">
            {title}
          </h1>
          <p className="text-gray-500 font-medium text-sm sm:text-base leading-relaxed px-4">
            {subtitle}
          </p>
        </div>

        {children}

      </div>
    </div>
  </div>
);

// 2. حقول إدخال نقية بخطوط ناعمة
const PristineInput = ({ icon: Icon, ...props }) => (
  <div className="relative group transition-all duration-300">
    <div className="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-kandura-gold transition-colors duration-300 z-10">
      <Icon className="w-5 h-5" strokeWidth={1.5} />
    </div>

    <input
      {...props}
      className={`
        w-full bg-[#FDFCFB] hover:bg-white border-2 border-transparent hover:border-gray-100
        focus:bg-white focus:border-kandura-gold/30 focus:shadow-[0_4px_20px_-5px_rgba(212,175,55,0.15)]
        py-4 pr-12 pl-4 rounded-2xl outline-none transition-all duration-300
        text-kandura-brownDark font-medium placeholder:text-gray-400
        ${props.className || ''}
      `}
    />
  </div>
);

// --- Login Page ---

export const LoginForm = () => {
  const { t } = useTranslation(); // 🚀 تعريف الترجمة
  const { login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [formData, setFormData] = useState({ phone: '', password: '' });
  const [rememberMe, setRememberMe] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errors, setErrors] = useState({});

  const from = location.state?.from?.pathname || "/dashboard";

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    setErrors({});

    try {
      await login(formData, rememberMe);
      navigate(from, { replace: true });
    } catch (err) {
      if (err.status === 422) setErrors(err.errors);
      else alert(err.message || t('auth.login.errorAlert')); // 🚀 ترجمة رسالة الخطأ
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <KanduraLayout
      title={t('auth.login.title')} // 🚀 ترجمة العنوان
      subtitle={t('auth.login.subtitle')} // 🚀 ترجمة الوصف
    >
      <form onSubmit={handleSubmit} className="space-y-5">
        <div className="space-y-1.5">
          <PristineInput
            type="text"
            dir="rtl"
            icon={Phone}
            placeholder={t('auth.common.phonePlaceholder')} // 🚀 ترجمة الـ Placeholder
            onChange={e => setFormData({...formData, phone: e.target.value})}
          />
          <FieldError error={errors.phone} />
        </div>

        <div className="space-y-1.5">
          <PristineInput
            type="password"
            icon={Lock}
            placeholder={t('auth.common.passwordPlaceholder')} // 🚀 ترجمة الـ Placeholder
            onChange={e => setFormData({...formData, password: e.target.value})}
          />
          <FieldError error={errors.password} />
        </div>

        <div className="flex items-center justify-between pt-2 px-1">
          <label className="flex items-center gap-3 cursor-pointer group">
            <div className="relative flex items-center justify-center">
              <input
                type="checkbox"
                checked={rememberMe}
                onChange={(e) => setRememberMe(e.target.checked)}
                className="peer sr-only"
              />
              <div className="w-5 h-5 border-2 border-gray-300 rounded-md transition-colors group-hover:border-kandura-brownDark peer-checked:bg-kandura-brownDark peer-checked:border-kandura-brownDark"></div>
              <Sparkles className="absolute w-3 h-3 text-kandura-gold opacity-0 peer-checked:opacity-100 transition-all duration-300 scale-0 peer-checked:scale-100" />
            </div>
            <span className="text-sm font-semibold text-gray-600 group-hover:text-kandura-brownDark transition-colors">
              {t('auth.login.rememberMe')}
            </span>
          </label>
          <button type="button" className="text-sm font-semibold text-kandura-gold hover:text-kandura-brownDark transition-colors">
            {t('auth.login.forgotPassword')}
          </button>
        </div>

        {/* زر مستوحى من لون العقال/الجلد الداكن مع بريق ذهبي */}
        <button
          type="submit"
          disabled={isSubmitting}
          className="w-full relative overflow-hidden bg-kandura-brownDark text-white py-4 rounded-2xl font-bold text-lg transition-all duration-300 hover:bg-kandura-brown hover:shadow-[0_10px_30px_-10px_rgba(42,26,23,0.5)] active:scale-[0.98] flex items-center justify-center gap-3 group mt-4 disabled:opacity-70"
        >
          {isSubmitting ? (
            <Loader2 className="w-6 h-6 animate-spin text-kandura-gold" />
          ) : (
            <>
              <span className="relative z-10">{t('auth.login.submitBtn')}</span>
              <ArrowLeft className="w-5 h-5 relative z-10 group-hover:-translate-x-2 transition-transform duration-300 text-kandura-gold" />
            </>
          )}
        </button>
      </form>

      <div className="mt-10 text-center">
        <p className="text-sm font-medium text-gray-500">
          {t('auth.login.noAccount')}{' '}
          <Link to="/register" className="font-bold text-kandura-brownDark hover:text-kandura-gold transition-colors relative after:absolute after:bottom-0 after:right-0 after:w-0 after:h-0.5 after:bg-kandura-gold hover:after:w-full after:transition-all after:duration-300">
            {t('auth.login.registerLink')}
          </Link>
        </p>
      </div>
    </KanduraLayout>
  );
};

// --- Register Page ---

export const RegisterForm = () => {
  const { t } = useTranslation(); // 🚀 تعريف الترجمة
  const { register } = useAuth();
  const navigate = useNavigate();
  const [formData, setFormData] = useState({
    nameAr: '',
    phone: '',
    password: '',
    password_confirmation: '',
  });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errors, setErrors] = useState({});

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrors({});
    setIsSubmitting(true);

    const payload = {
      name: { ar: formData.nameAr, en: formData.nameAr },
      phone: formData.phone,
      password: formData.password,
      password_confirmation: formData.password_confirmation,
    };

    try {
      await register(payload);
      navigate("/dashboard", { replace: true });
    } catch (err) {
      if (err.status === 422) setErrors(err.errors);
      else alert(err.message || t('auth.register.errorAlert')); // 🚀 ترجمة رسالة الخطأ
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <KanduraLayout
      title={t('auth.register.title')} // 🚀 ترجمة العنوان
      subtitle={t('auth.register.subtitle')} // 🚀 ترجمة الوصف
    >
      <form onSubmit={handleSubmit} className="space-y-5">
        <div className="space-y-1.5">
          <PristineInput
            type="text"
            icon={User}
            placeholder={t('auth.register.namePlaceholder')} // 🚀 ترجمة
            onChange={e => setFormData({...formData, nameAr: e.target.value})}
          />
          <FieldError error={errors['name.ar']} />
        </div>

        <div className="space-y-1.5">
          <PristineInput
            type="text"
            dir="rtl"
            icon={Phone}
            placeholder={t('auth.common.phoneOnlyPlaceholder')} // 🚀 ترجمة
            onChange={e => setFormData({...formData, phone: e.target.value})}
          />
          <FieldError error={errors.phone} />
        </div>

        <div className="space-y-1.5">
          <PristineInput
            type="password"
            icon={Lock}
            placeholder={t('auth.common.passwordPlaceholder')} // 🚀 ترجمة
            onChange={e => setFormData({...formData, password: e.target.value})}
          />
          <FieldError error={errors.password} />
        </div>

        <div className="space-y-1.5">
          <PristineInput
            type="password"
            icon={Lock}
            autoComplete="new-password"
            placeholder={t('auth.register.passwordConfirmationPlaceholder')}
            onChange={e => setFormData({...formData, password_confirmation: e.target.value})}
          />
          <FieldError error={errors.password_confirmation} />
        </div>

        <button
          type="submit"
          disabled={isSubmitting}
          className="w-full relative overflow-hidden bg-kandura-brownDark text-white py-4 rounded-2xl font-bold text-lg transition-all duration-300 hover:bg-kandura-brown hover:shadow-[0_10px_30px_-10px_rgba(42,26,23,0.5)] active:scale-[0.98] flex items-center justify-center gap-3 group mt-8 disabled:opacity-70"
        >
          {isSubmitting ? (
            <Loader2 className="w-6 h-6 animate-spin text-kandura-gold" />
          ) : (
            <>
              <span className="relative z-10">{t('auth.register.submitBtn')}</span>
              <ArrowLeft className="w-5 h-5 relative z-10 group-hover:-translate-x-2 transition-transform duration-300 text-kandura-gold" />
            </>
          )}
        </button>
      </form>

      <div className="mt-10 text-center">
        <p className="text-sm font-medium text-gray-500">
          {t('auth.register.hasAccount')}{' '}
          <Link to="/login" className="font-bold text-kandura-brownDark hover:text-kandura-gold transition-colors relative after:absolute after:bottom-0 after:right-0 after:w-0 after:h-0.5 after:bg-kandura-gold hover:after:w-full after:transition-all after:duration-300">
            {t('auth.register.loginLink')}
          </Link>
        </p>
      </div>
    </KanduraLayout>
  );
};
