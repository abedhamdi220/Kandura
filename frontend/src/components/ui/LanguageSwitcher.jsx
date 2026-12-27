import React from 'react';
import { useTranslation } from 'react-i18next';
import { Globe } from 'lucide-react';

export const LanguageSwitcher = ({ className = '' }) => {
  const { i18n } = useTranslation();
  const isRTL = i18n.language?.startsWith('ar');

  const toggleLanguage = () => {
    const newLang = isRTL ? 'en' : 'ar';
    i18n.changeLanguage(newLang);
    // تحديث اتجاه الصفحة في الـ HTML مباشرة لضمان استجابة سريعة
    document.documentElement.dir = newLang === 'ar' ? 'rtl' : 'ltr';
    document.documentElement.lang = newLang;
  };

  return (
    <button
      onClick={toggleLanguage}
      className={`flex items-center gap-2 px-3 py-1.5 rounded-full border border-gray-200/50 bg-white/50 backdrop-blur-sm text-kandura-brownDark hover:bg-white hover:border-kandura-gold/30 hover:text-kandura-gold hover:shadow-sm transition-all duration-300 group ${className}`}
      title={isRTL ? 'Switch to English' : 'التبديل للعربية'}
    >
      <Globe className="w-4 h-4 text-kandura-gold group-hover:rotate-180 transition-transform duration-500" strokeWidth={1.5} />
      <span className="text-xs font-bold uppercase tracking-widest mt-0.5">
        {isRTL ? 'EN' : 'عربي'}
      </span>
    </button>
  );
};
