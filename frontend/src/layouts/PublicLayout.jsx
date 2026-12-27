import React from 'react';
import { Outlet, Link, ScrollRestoration, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { LanguageSwitcher } from '../components/ui/LanguageSwitcher'; // 🚀 استدعاء زر اللغة

export const PublicLayout = () => {
  const location = useLocation();
  const { t, i18n } = useTranslation();
  const isRTL = i18n.language?.startsWith('ar');

  return (
    <div className={`min-h-screen bg-[#F5F0E8] ${isRTL ? 'text-right' : 'text-left'} font-sans flex flex-col selection:bg-kandura-gold/20 selection:text-kandura-brownDark`} dir={isRTL ? 'rtl' : 'ltr'}>
      <ScrollRestoration />

      <header className="sticky top-0 z-50 bg-white/80 backdrop-blur-xl border-b border-kandura-gold/10 shadow-[0_4px_30px_rgba(0,0,0,0.03)]">
        <div className="max-w-7xl mx-auto px-6 lg:px-8 h-20 flex items-center justify-between">

          <Link to="/" className="flex items-center gap-3 group">
            <div className="w-10 h-10 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-lg shadow-[0_4px_10px_rgba(212,175,55,0.3)] transition-transform duration-300 group-hover:scale-105">
              K
            </div>
            <span className="font-serif font-bold text-2xl text-kandura-brownDark tracking-tight group-hover:text-kandura-brown transition-colors hidden sm:block">
              {t('layouts.brandName')}
            </span>
          </Link>

          <div className="flex items-center gap-4 sm:gap-6">
             <LanguageSwitcher /> {/* 🚀 زر اللغة هنا */}
             <Link to="/explore" className="text-sm font-semibold text-kandura-brown hover:text-kandura-gold transition-colors duration-300">
               {t('layouts.public.gallery')}
             </Link>
             <div className="w-px h-5 bg-gray-300 hidden sm:block"></div>
             <Link
                to="/login"
                state={{ from: location }}
                className="px-6 py-2.5 rounded-full bg-kandura-brownDark text-white text-sm font-bold hover:bg-kandura-brown hover:shadow-lg transition-all duration-300"
              >
               {t('layouts.public.login')}
             </Link>
          </div>
        </div>
      </header>

      <main className="flex-1 flex flex-col">
        <Outlet />
      </main>

      <footer className="bg-white border-t border-kandura-gold/10 mt-auto">
        <div className="max-w-7xl mx-auto px-6 py-10 flex flex-col items-center justify-center space-y-4">
          <div className="w-8 h-8 rounded-full bg-kandura-brownDark/5 flex items-center justify-center text-kandura-gold font-serif font-bold text-sm">K</div>
          <p className="text-sm text-gray-500 font-medium">{t('layouts.public.copyright', { year: new Date().getFullYear() })}</p>
        </div>
      </footer>
    </div>
  );
};
