import React, { useState, useEffect } from 'react';
import { Shirt, Wallet, Clock, ChevronLeft, Bookmark } from 'lucide-react';
import { Link } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { orderService, designService, walletService } from '../../services/api';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة

// --- المكون الإبداعي: بطاقة المشغل الفاخرة بدلاً من كرتون الشحن ---
const LuxuryOrderTag = () => (
  <div className="relative w-12 h-16 bg-kandura-brownDark rounded-b-2xl rounded-t-md flex flex-col items-center justify-start pt-2 shrink-0 shadow-lg group-hover:shadow-[0_15px_30px_rgba(212,175,55,0.2)] group-hover:-translate-y-2 transition-all duration-500 border border-white/10">
    {/* الخيط الذهبي */}
    <div className="absolute -top-4 left-1/2 -translate-x-1/2 w-0.5 h-5 bg-gradient-to-b from-transparent to-kandura-gold"></div>
    {/* ثقب البطاقة */}
    <div className="w-2.5 h-2.5 bg-[#FDFCFB] rounded-full shadow-inner mb-2 z-10 border border-kandura-brownDark"></div>
    {/* الشعار */}
    <span className="font-serif text-kandura-gold font-bold text-base leading-none">K</span>
    {/* تفاصيل البطاقة (خطوط وهمية) */}
    <div className="w-5 h-0.5 bg-kandura-gold/20 mt-1.5 rounded-full"></div>
    <div className="w-3 h-0.5 bg-kandura-gold/20 mt-1 rounded-full"></div>
  </div>
);

export const DashboardOverview = () => {
  const { t } = useTranslation(); // 🚀 تعريف دالة الترجمة
  const { user } = useAuth();
  const [stats, setStats] = useState({ recentOrders: [], designsCount: null, walletBalance: null, activeOrdersCount: null });
  const [loadErrors, setLoadErrors] = useState({});
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    let isActive = true;

    const fetchDashboardData = async () => {
      setIsLoading(true);
      const results = await Promise.allSettled([
        orderService.getOrders({ per_page: 3 }),
        designService.getDesigns({ per_page: 1 }),
        walletService.getBalance(),
        orderService.getOrders({ per_page: 1, status: 'pending' }),
        orderService.getOrders({ per_page: 1, status: 'confirmed' }),
        orderService.getOrders({ per_page: 1, status: 'processing' }),
      ]);

      if (!isActive) return;

      const [recentOrdersResult, designsResult, walletResult, pendingResult, confirmedResult, processingResult] = results;
      const recentOrdersFailed = recentOrdersResult.status === 'rejected';
      const designsFailed = designsResult.status === 'rejected';
      const walletFailed = walletResult.status === 'rejected';
      const activeOrdersFailed = [pendingResult, confirmedResult, processingResult]
        .some((result) => result.status === 'rejected');

      if (recentOrdersFailed) console.error('Error fetching recent orders:', recentOrdersResult.reason);
      if (designsFailed) console.error('Error fetching design count:', designsResult.reason);
      if (walletFailed) console.error('Error fetching wallet balance:', walletResult.reason);
      if (activeOrdersFailed) {
        console.error('Error fetching active order counts:', [pendingResult, confirmedResult, processingResult]
          .filter((result) => result.status === 'rejected')
          .map((result) => result.reason));
      }

      const recentOrders = recentOrdersFailed
        ? []
        : (Array.isArray(recentOrdersResult.value?.data) ? recentOrdersResult.value.data : []);
      const designsCount = designsFailed
        ? null
        : Number(designsResult.value?.meta?.total ?? designsResult.value?.data?.length ?? 0);
      const walletData = walletFailed ? null : walletResult.value?.data;
      const walletBalance = walletData?.formatted_balance
        || (walletData?.balance != null ? String(walletData.balance) : null);
      const activeOrdersCount = activeOrdersFailed
        ? null
        : [pendingResult, confirmedResult, processingResult]
          .reduce((total, result) => total + Number(result.value?.meta?.total ?? 0), 0);

      setStats({ recentOrders, designsCount, walletBalance, activeOrdersCount });
      setLoadErrors({
        recentOrders: recentOrdersFailed,
        designs: designsFailed,
        wallet: walletFailed || !walletBalance,
        activeOrders: activeOrdersFailed,
      });
      setIsLoading(false);
    };

    fetchDashboardData();

    return () => {
      isActive = false;
    };
  }, []);

  if (isLoading) {
    return (
      <div className="space-y-8 animate-pulse">
        <div className="h-40 bg-white rounded-[2.5rem] shadow-sm"></div>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          {[1, 2, 3].map(i => <div key={i} className="h-44 bg-white rounded-[2rem] shadow-sm"></div>)}
        </div>
        <div className="h-64 bg-white rounded-[2.5rem] shadow-sm"></div>
      </div>
    );
  }

  const StatCard = ({ title, value, icon: Icon, linkTo, linkText, delay }) => (
    <div className="bg-white p-8 rounded-[2rem] shadow-[0_10px_30px_-15px_rgba(62,39,35,0.05)] border border-gray-50 flex flex-col justify-between group hover:shadow-[0_20px_40px_-15px_rgba(212,175,55,0.2)] hover:-translate-y-1 transition-all duration-500 relative overflow-hidden animate-in fade-in slide-in-from-bottom-8 fill-mode-both" style={{ animationDelay: delay }}>
      <div className="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-kandura-gold/10 to-transparent rounded-bl-full -z-10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
      <div className="flex justify-between items-start mb-6">
        <div className="w-14 h-14 rounded-2xl bg-[#F5F0E8] flex items-center justify-center group-hover:bg-kandura-brownDark group-hover:shadow-lg transition-all duration-500">
          <Icon className="w-6 h-6 text-kandura-brownDark group-hover:text-kandura-gold transition-colors duration-500" strokeWidth={1.5} />
        </div>
      </div>
      <div>
        <p className="text-sm font-semibold text-gray-400 mb-2">{title}</p>
        <h3 className="text-3xl font-serif font-bold text-kandura-brownDark" dir="ltr">{value}</h3>
      </div>
      <div className="mt-6 pt-6 border-t border-gray-100 relative">
        <Link to={linkTo} className="text-sm font-bold text-kandura-brown hover:text-kandura-goldDark flex items-center gap-2 group/link transition-colors">
          {linkText} <ChevronLeft className="w-4 h-4 rtl:rotate-0 ltr:rotate-180 rtl:group-hover/link:-translate-x-1.5 ltr:group-hover/link:translate-x-1.5 transition-transform duration-300" />
        </Link>
      </div>
    </div>
  );

  return (
    <div className="space-y-8">
      {Object.values(loadErrors).some(Boolean) && (
        <div role="alert" className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
          {t('dashboard.overview.loadError', 'Some dashboard information could not be loaded. Please refresh and try again.')}
        </div>
      )}
      <div className="bg-kandura-brownDark rounded-[2.5rem] shadow-2xl p-10 sm:p-12 text-white relative overflow-hidden group animate-in fade-in slide-in-from-top-4 duration-700">
        <div className="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/10 to-transparent group-hover:animate-[shimmer_2s_infinite] skew-x-12"></div>
        <div className="absolute top-0 left-0 w-full h-full bg-[radial-gradient(circle_at_top_right,_var(--tw-gradient-stops))] from-kandura-gold/20 via-transparent to-transparent opacity-60"></div>
        <div className="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div>
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 backdrop-blur-md mb-4">
              <span className="w-2 h-2 rounded-full bg-kandura-gold animate-pulse"></span>
              <span className="text-xs font-bold text-kandura-gold tracking-wider">{t('dashboard.overview.badge')}</span>
            </div>
            <h1 className="text-3xl md:text-4xl font-serif font-bold mb-3 tracking-tight">
              {t('dashboard.overview.welcome')} {user?.name || t('dashboard.overview.fallbackUser')}
            </h1>
            <p className="text-gray-300 font-light text-lg">{t('dashboard.overview.desc')}</p>
          </div>
          <Link to="/builder" className="shrink-0 inline-flex items-center gap-2 px-8 py-4 bg-white text-kandura-brownDark rounded-2xl font-bold hover:bg-kandura-gold hover:text-white hover:shadow-[0_0_20px_rgba(212,175,55,0.4)] transition-all duration-500 transform hover:-translate-y-1">
            <Shirt className="w-5 h-5" strokeWidth={1.5} /> {t('dashboard.overview.newDesignBtn')}
          </Link>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        <StatCard title={t('dashboard.overview.stats.designsTitle')} value={stats.designsCount ?? '—'} icon={Shirt} linkTo="/dashboard/designs" linkText={t('dashboard.overview.stats.designsLink')} delay="100ms" />
        <StatCard title={t('dashboard.overview.stats.walletTitle')} value={stats.walletBalance ?? '—'} icon={Wallet} linkTo="/dashboard/wallet" linkText={t('dashboard.overview.stats.walletLink')} delay="200ms" />
        <StatCard title={t('dashboard.overview.stats.ordersTitle')} value={stats.activeOrdersCount ?? '—'} icon={Bookmark} linkTo="/dashboard/orders" linkText={t('dashboard.overview.stats.ordersLink')} delay="300ms" />
      </div>

      <div className="bg-white rounded-[2.5rem] shadow-[0_10px_30px_-15px_rgba(62,39,35,0.05)] border border-white p-8 sm:p-10 animate-in fade-in slide-in-from-bottom-8 duration-700 delay-300 fill-mode-both">
        <div className="flex justify-between items-center mb-10">
          <h2 className="text-2xl font-serif font-bold text-kandura-brownDark">{t('dashboard.overview.recentOrders.title')}</h2>
          <Link to="/dashboard/orders" className="text-sm font-bold text-kandura-gold hover:text-kandura-goldDark transition-colors">{t('dashboard.overview.recentOrders.viewAll')}</Link>
        </div>

        {loadErrors.recentOrders ? (
          <div role="alert" className="py-12 text-center text-red-600">{t('dashboard.overview.recentOrders.loadError', 'Unable to load recent orders.')}</div>
        ) : stats.recentOrders.length === 0 ? (
          <div className="text-center py-16 bg-[#FDFCFB] rounded-[2rem] border border-dashed border-gray-200">
            <div className="w-16 h-16 bg-[#F5F0E8] rounded-full mx-auto mb-6 flex items-center justify-center"><Bookmark className="w-8 h-8 text-kandura-brownDark/30" strokeWidth={1.5} /></div>
            <p className="text-gray-500 font-medium text-lg">{t('dashboard.overview.recentOrders.empty')}</p>
          </div>
        ) : (
          <div className="space-y-6">
            {stats.recentOrders.map((order, idx) => (
              <div key={order.id} className="flex flex-col sm:flex-row justify-between items-start sm:items-center p-6 rounded-[2rem] border border-gray-50 hover:border-kandura-gold/30 hover:shadow-[0_15px_30px_-10px_rgba(62,39,35,0.08)] transition-all duration-500 bg-[#FDFCFB] hover:bg-white gap-4 group animate-in fade-in slide-in-from-right-4 fill-mode-both" style={{ animationDelay: `${400 + (idx * 100)}ms` }}>
                <div className="flex items-center gap-6">
                  {/* هنا يظهر الإبداع: التيكيت الفاخر */}
                  <LuxuryOrderTag />
                  <div>
                    <span className="text-[10px] text-gray-400 font-bold tracking-widest uppercase mb-1 block">{t('dashboard.overview.recentOrders.itemNumber')}</span>
                    <h4 className="font-serif font-bold text-xl text-kandura-brownDark">{order.order_number || order.formatted_number}</h4>
                    <p className="text-sm text-gray-500 mt-1.5 flex items-center gap-1.5">
                      <Clock className="w-3.5 h-3.5" /> {order.created_at?.split(' ')[0]}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-6 w-full sm:w-auto justify-between sm:justify-end border-t sm:border-0 border-gray-100 pt-4 sm:pt-0">
                  <div className="rtl:text-right ltr:text-left">
                    <span className="text-[10px] text-gray-400 font-bold tracking-widest uppercase mb-1 block">{t('dashboard.overview.recentOrders.investment')}</span>
                    <span className="font-serif font-bold text-2xl text-kandura-brownDark">{order.grand_total} <span className="text-sm text-gray-500 font-sans font-normal">{t('dashboard.overview.recentOrders.currency')}</span></span>
                  </div>
                  <span className="px-5 py-2.5 rounded-xl text-xs font-bold bg-[#F5F0E8] text-kandura-brownDark border border-kandura-brownDark/5 shadow-inner">
                    {order.status_label || order.status}
                  </span>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
