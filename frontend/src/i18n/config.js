import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import LanguageDetector from 'i18next-browser-languagedetector';

import arTranslations from './locales/ar.json';
import enTranslations from './locales/en.json';

i18n
  .use(LanguageDetector) // لاكتشاف لغة المتصفح أو القراءة من الـ localStorage
  .use(initReactI18next) // لربط i18next مع React
  .init({
    resources: {
      en: { translation: enTranslations },
      ar: { translation: arTranslations }
    },
    fallbackLng: 'ar', // اللغة الافتراضية

    // اكتشاف اللغة من localStorage (نفس المفتاح المستخدم في apiClient)
    detection: {
      order: ['localStorage', 'navigator'],
      lookupLocalStorage: 'app_locale',
      caches: ['localStorage'],
    },

    interpolation: {
      escapeValue: false // React يحمي من ثغرات XSS افتراضياً
    }
  });

export default i18n;
