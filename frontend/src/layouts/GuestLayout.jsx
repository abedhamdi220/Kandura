import React from 'react';
import { Navigate, Outlet, ScrollRestoration, Link } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { useTranslation } from 'react-i18next';
import { LanguageSwitcher } from '../components/ui/LanguageSwitcher'; // 🚀 استدعاء زر اللغة

export const GuestLayout = () => {
  const { isAuthenticated, isLoading } = useAuth();
  const { t, i18n } = useTranslation();
  const isRTL = i18n.language?.startsWith('ar');

  if (isLoading) return null;

  if (isAuthenticated) {
    return <Navigate to="/dashboard" replace />;
  }

  return (
    <div className={`min-h-screen bg-[#F5F0E8] ${isRTL ? 'text-right' : 'text-left'} font-sans flex flex-col relative overflow-hidden`} dir={isRTL ? 'rtl' : 'ltr'}>
      <ScrollRestoration />

      {/* Floating Transparent Header */}
      <header className="absolute top-0 w-full z-50 py-6">
        <div className="max-w-7xl mx-auto px-6 lg:px-8 flex items-center justify-between">
          <Link to="/" className="flex items-center gap-3 group">
            <div className="w-10 h-10 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-lg shadow-[0_4px_15px_rgba(212,175,55,0.4)] transition-transform duration-300 group-hover:scale-105 group-hover:rotate-6">
              K
            </div>
            <span className="font-serif font-bold text-2xl text-kandura-brownDark tracking-tight hidden sm:block">
              {t('layouts.brandName')}
            </span>
          </Link>

          <LanguageSwitcher className="shadow-sm" /> {/* 🚀 إضافة زر التبديل هنا */}
        </div>
      </header>

      {/* Main Content Area */}
      <main className="flex-1 flex items-center justify-center w-full z-10">
        <Outlet />
      </main>
    </div>
  );
};
