import React, { useState, useEffect, useRef } from 'react';
import { Navigate, Outlet, NavLink, Link, useLocation, ScrollRestoration } from 'react-router-dom';
import { User, LogOut, Scissors, ShoppingBag, Package, Bell, Wallet, MapPin, Shirt, Grid, Sparkles, ChevronDown } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { useCart } from '../contexts/CartContext';
import { useTranslation } from 'react-i18next';
import { LanguageSwitcher } from '../components/ui/LanguageSwitcher'; // 🚀 استدعاء الزر

export const ProtectedLayout = () => {
  const { user, isAuthenticated, authVerificationError, isLoading, logout, fetchUserProfile } = useAuth();
  const { cartItems } = useCart();
  const location = useLocation();
  const { t, i18n } = useTranslation();

  const isRtl = i18n.language === 'ar';

  const [isProfileMenuOpen, setIsProfileMenuOpen] = useState(false);
  const profileMenuRef = useRef(null);

  useEffect(() => {
    setIsProfileMenuOpen(false);
  }, [location.pathname]);

  useEffect(() => {
    const handleClickOutside = (event) => {
      if (profileMenuRef.current && !profileMenuRef.current.contains(event.target)) {
        setIsProfileMenuOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  if (isLoading) return null;

  if (authVerificationError) {
    return (
      <div className="min-h-[70vh] flex items-center justify-center px-4">
        <div role="alert" className="w-full max-w-lg rounded-[2rem] border border-amber-200 bg-white p-8 text-center shadow-xl">
          <h2 className="mb-3 text-xl font-bold text-kandura-brownDark">
            {t('auth.sessionVerification.title', 'We could not verify your session')}
          </h2>
          <p className="mb-6 text-sm leading-6 text-gray-600">
            {t('auth.sessionVerification.description', 'Your saved sign-in token is still available. Check your connection and try again.')}
          </p>
          <div className="flex flex-col justify-center gap-3 sm:flex-row">
            <button
              type="button"
              onClick={() => fetchUserProfile().catch(() => {})}
              className="rounded-xl bg-kandura-brownDark px-6 py-3 font-bold text-white"
            >
              {t('common.retry', 'Try again')}
            </button>
            <button
              type="button"
              onClick={logout}
              className="rounded-xl border border-gray-200 px-6 py-3 font-bold text-gray-600"
            >
              {t('auth.signInAgain', 'Sign in again')}
            </button>
          </div>
        </div>
      </div>
    );
  }

  if (!isAuthenticated) return <Navigate to="/login" replace state={{ from: location }} />;

  const MainNavLink = ({ to, label, end = false }) => (
    <NavLink
      to={to}
      end={end}
      className={({ isActive }) => `
        relative px-4 py-2 text-sm font-bold transition-all duration-300
        ${isActive ? 'text-kandura-brownDark' : 'text-gray-500 hover:text-kandura-brownDark'}
      `}
    >
      {({ isActive }) => (
        <>
          {label}
          <span className={`absolute -bottom-1 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-kandura-gold transition-all duration-300 ${isActive ? 'opacity-100 scale-100' : 'opacity-0 scale-0'}`}></span>
        </>
      )}
    </NavLink>
  );

  const DrawerLink = ({ to, icon: Icon, label, badge }) => (
    <Link to={to} className="flex items-center justify-between px-4 py-3.5 rounded-2xl hover:bg-[#F5F0E8] transition-colors group">
      <div className="flex items-center gap-3">
        <div className="w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm group-hover:scale-110 transition-transform">
          <Icon className="w-4 h-4 text-kandura-brownDark group-hover:text-kandura-gold transition-colors" />
        </div>
        <span className="font-bold text-sm text-gray-700 group-hover:text-kandura-brownDark">{label}</span>
      </div>
      {badge && <span className="bg-kandura-gold text-white text-[10px] font-bold px-2 py-0.5 rounded-md">{badge}</span>}
    </Link>
  );

  const MobileDockLink = ({ to, icon: Icon, label, badge, end = false }) => (
    <NavLink to={to} end={end} className={({ isActive }) => `relative flex flex-col items-center gap-1 p-2 transition-colors ${isActive ? 'text-kandura-brownDark' : 'text-gray-400'}`}>
      {({ isActive }) => (
        <>
          <div className={`relative flex items-center justify-center w-12 h-8 rounded-full transition-all duration-300 ${isActive ? 'bg-kandura-gold/10' : 'bg-transparent'}`}>
            <Icon className={`w-5 h-5 ${isActive ? 'text-kandura-gold' : ''}`} strokeWidth={isActive ? 2.5 : 2} />
            {badge && <span className={`absolute -top-1 ${isRtl ? '-right-1' : '-left-1'} w-4 h-4 bg-kandura-brownDark text-white text-[10px] font-bold rounded-full flex items-center justify-center border-2 border-white`}>{badge}</span>}
          </div>
          <span className="text-[10px] font-bold">{label}</span>
        </>
      )}
    </NavLink>
  );

  return (
    <div className={`min-h-screen bg-[#F5F0E8] ${isRtl ? 'text-right' : 'text-left'} font-sans flex flex-col selection:bg-kandura-gold/20 pb-24 lg:pb-0`} dir={isRtl ? 'rtl' : 'ltr'}>
      <ScrollRestoration />

      <header className="fixed top-4 sm:top-6 left-1/2 -translate-x-1/2 w-[95%] max-w-[1200px] z-50 bg-white/80 backdrop-blur-xl border border-white/50 rounded-[2rem] shadow-[0_10px_40px_-10px_rgba(62,39,35,0.08)] px-4 py-3 flex items-center justify-between transition-all">

        <Link to="/" className="flex items-center gap-3 group shrink-0">
          <div className="w-10 h-10 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-lg shadow-md transition-transform duration-300 group-hover:scale-105">
            K
          </div>
          <span className="font-serif font-bold text-xl text-kandura-brownDark hidden sm:block">
            {t('layouts.brandName')}
          </span>
        </Link>

        <nav className="hidden lg:flex items-center gap-2 bg-[#FDFCFB] px-3 py-1.5 rounded-full border border-gray-100 shadow-inner">
          <MainNavLink to="/dashboard" end label={t('layouts.nav.overview')} />
          <MainNavLink to="/builder" label={t('layouts.nav.builder')} />
          <MainNavLink to="/dashboard/designs" label={t('layouts.nav.myDesigns')} />
          <MainNavLink to="/explore" label={t('layouts.nav.gallery')} />
        </nav>

        <div className="flex items-center gap-2 sm:gap-4 shrink-0">

          <LanguageSwitcher className="hidden md:flex" /> {/* 🚀 الزر مضاف هنا للشاشات المتوسطة والكبيرة */}

          <Link to="/cart" className="relative p-2.5 text-gray-500 hover:text-kandura-brownDark hover:bg-white rounded-full transition-all">
            <ShoppingBag className="w-5 h-5" />
            {cartItems.length > 0 && (
              <span className="absolute top-1.5 right-1.5 w-4 h-4 bg-kandura-gold text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                {cartItems.length}
              </span>
            )}
          </Link>

          <Link to="/dashboard/notifications" className="relative p-2.5 text-gray-500 hover:text-kandura-brownDark hover:bg-white rounded-full transition-all hidden sm:block">
            <Bell className="w-5 h-5" />
          </Link>

          <div className="w-px h-6 bg-gray-200 mx-1 hidden sm:block"></div>

          <div className="relative" ref={profileMenuRef}>
            <button
              onClick={() => setIsProfileMenuOpen(!isProfileMenuOpen)}
              className="flex items-center gap-2 pl-2 pr-1 py-1 bg-white rounded-full border border-gray-100 shadow-sm hover:shadow-md transition-all group"
            >
              <div className="w-8 h-8 rounded-full overflow-hidden border border-gray-50 bg-[#F5F0E8] flex items-center justify-center">
                {user?.avatar ? (
                  <img src={user.avatar} alt="Avatar" className="w-full h-full object-cover" />
                ) : (
                  <User className="w-4 h-4 text-kandura-gold" />
                )}
              </div>
              <span className="text-sm font-bold text-kandura-brownDark hidden sm:block max-w-[100px] truncate">
                {user?.name || t('layouts.nav.myAccount')}
              </span>
              <ChevronDown className={`w-4 h-4 text-gray-400 transition-transform hidden sm:block ${isProfileMenuOpen ? 'rotate-180' : ''}`} />
            </button>

            {isProfileMenuOpen && (
              <div className={`absolute ${isRtl ? 'left-0' : 'right-0'} mt-3 w-72 bg-white/95 backdrop-blur-xl rounded-[2rem] shadow-[0_20px_60px_-15px_rgba(62,39,35,0.15)] border border-white p-3 animate-in fade-in zoom-in-95 slide-in-from-top-4 duration-200`}>
                <div className="px-4 py-3 mb-2 bg-[#F5F0E8] rounded-xl flex items-center gap-3">
                   <div className="flex-1 overflow-hidden">
                     <p className="text-xs text-gray-500 font-bold uppercase tracking-wider mb-0.5">{t('layouts.userMenu.welcome')}</p>
                     <p className="font-serif font-bold text-kandura-brownDark truncate text-lg">{user?.name}</p>
                   </div>
                   <Sparkles className="w-5 h-5 text-kandura-gold" />
                </div>

                <div className="space-y-1">
                  <DrawerLink to="/dashboard/orders" icon={Package} label={t('layouts.userMenu.orders')} />
                  <DrawerLink to="/dashboard/wallet" icon={Wallet} label={t('layouts.userMenu.wallet')} />
                  <DrawerLink to="/dashboard/addresses" icon={MapPin} label={t('layouts.userMenu.addresses')} />
                  <DrawerLink to="/dashboard/profile" icon={User} label={t('layouts.userMenu.profile')} />

                  {/* خيار اللغة للشاشات الصغيرة داخل القائمة المنسدلة */}
                  <div className="md:hidden mt-2 pt-2 border-t border-gray-100 flex justify-center">
                    <LanguageSwitcher className="w-full justify-center !bg-transparent border-0" />
                  </div>
                </div>

                <div className="mt-2 pt-2 border-t border-gray-50">
                  <button onClick={logout} className="w-full flex items-center justify-between px-4 py-3.5 rounded-2xl hover:bg-red-50 text-gray-500 hover:text-red-600 transition-colors group">
                    <span className="font-bold text-sm">{t('layouts.userMenu.logout')}</span>
                    <LogOut className={`w-4 h-4 transition-transform ${isRtl ? 'group-hover:-translate-x-1' : 'group-hover:translate-x-1'}`} />
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>
      </header>

      <main className="w-full max-w-[1400px] mx-auto pt-28 lg:pt-36 px-4 sm:px-6 lg:px-8 flex-1">
        <Outlet />
      </main>

      <nav className="lg:hidden fixed bottom-6 left-4 right-4 bg-white/90 backdrop-blur-xl border border-white/50 rounded-[2rem] shadow-[0_15px_40px_-10px_rgba(62,39,35,0.15)] px-4 py-2 flex justify-between items-center z-50">
        <MobileDockLink to="/dashboard" end icon={Grid} label={t('layouts.mobileNav.home')} />
        <MobileDockLink to="/builder" icon={Scissors} label={t('layouts.mobileNav.tailor')} />
        <MobileDockLink to="/dashboard/designs" icon={Shirt} label={t('layouts.mobileNav.wardrobe')} />
        <MobileDockLink to="/dashboard/orders" icon={Package} label={t('layouts.mobileNav.orders')} />
        <MobileDockLink to="/dashboard/profile" icon={User} label={t('layouts.mobileNav.account')} />
      </nav>

    </div>
  );
};
