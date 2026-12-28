import React, { useState, useEffect } from 'react';
import { Loader2, Wallet, Banknote, FileText, ArrowDownLeft, ArrowUpRight, Clock, Download, Shield } from 'lucide-react';
import { walletService, invoiceService } from '../../services/api';
import { API_BASE_URL, getAuthToken, clearAuthToken } from '../../api/apiClient';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة

export const FinancialDashboard = () => {
  const { t } = useTranslation(); // 🚀 تعريف دالة الترجمة
  const [wallet, setWallet] = useState(null);
  const [transactions, setTransactions] = useState([]);
  const [invoices, setInvoices] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [walletLoadError, setWalletLoadError] = useState(false);
  const [invoiceLoadError, setInvoiceLoadError] = useState(false);
  const [activeSubTab, setActiveSubTab] = useState('wallet');

  useEffect(() => {
    const fetchFinancialData = async () => {
      setIsLoading(true);
      try {
        const [walletResult, transResult, invoiceResult] = await Promise.allSettled([
          walletService.getBalance(),
          walletService.getTransactions(),
          invoiceService.getInvoices(),
        ]);

        if (walletResult.status === 'fulfilled') {
          const walletData = walletResult.value?.data?.data || walletResult.value?.data || walletResult.value;
          setWallet(walletData);
          setWalletLoadError(false);
        } else {
          console.error('Error fetching wallet balance:', walletResult.reason);
          setWallet(null);
          setWalletLoadError(true);
        }

        if (transResult.status === 'fulfilled') {
          const transData = transResult.value?.data?.data || transResult.value?.data || [];
          setTransactions(Array.isArray(transData) ? transData : (transData.data || []));
        } else {
          console.error('Error fetching wallet transactions:', transResult.reason);
          setTransactions([]);
        }

        if (invoiceResult.status === 'fulfilled') {
          const invoiceData = invoiceResult.value?.data?.data || invoiceResult.value?.data || [];
          setInvoices(Array.isArray(invoiceData) ? invoiceData : (invoiceData.data || []));
          setInvoiceLoadError(false);
        } else {
          console.error('Error fetching invoices:', invoiceResult.reason);
          setInvoices([]);
          setInvoiceLoadError(true);
        }
      } catch (err) {
        console.error('Error fetching financial data:', err);
        setWalletLoadError(true);
        setInvoiceLoadError(true);
      } finally {
        setIsLoading(false);
      }
    };
    fetchFinancialData();
  }, []);

  const handleDownloadInvoice = async (invoiceId, invoiceNumber) => {
    try {
      const response = await fetch(`${API_BASE_URL}/account/invoices/${invoiceId}/download`, {
        method: 'GET',
        headers: {
          'Authorization': `Bearer ${getAuthToken()}`,
          'Accept': 'application/pdf'
        }
      });
      if (response.status === 401) {
        clearAuthToken();
        window.dispatchEvent(new Event('auth:unauthorized'));
        throw new Error('Unauthorized');
      }
      if (!response.ok) throw new Error('Invoice download failed with status ' + response.status);

      const blob = await response.blob();
      const downloadUrl = window.URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = downloadUrl;
      link.download = `Invoice-${invoiceNumber || invoiceId}.pdf`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      window.URL.revokeObjectURL(downloadUrl);
    } catch (error) {
      alert(t('finance.feedback.downloadError')); // 🚀 ترجمة رسالة الخطأ
    }
  };

  if (isLoading) return <div className="min-h-[60vh] flex items-center justify-center"><Loader2 className="w-12 h-12 animate-spin text-kandura-gold" /></div>;

  return (
    <div className="max-w-[1200px] mx-auto animate-in fade-in duration-700">

      {/* Luxury Segmented Controls (Tabs) */}
      <div className="flex justify-center mb-10">
        <div className="bg-white/80 backdrop-blur-md p-1.5 rounded-full shadow-[0_10px_30px_-15px_rgba(62,39,35,0.05)] border border-white flex gap-2">
          <button
            onClick={() => setActiveSubTab('wallet')}
            className={`px-8 py-3.5 rounded-full text-sm font-bold transition-all duration-300 flex items-center gap-2 ${activeSubTab === 'wallet' ? 'bg-kandura-brownDark text-white shadow-md' : 'text-gray-500 hover:text-kandura-brownDark'}`}
          >
            <Wallet className="w-4 h-4" /> {t('finance.tabs.wallet')}
          </button>
          <button
            onClick={() => setActiveSubTab('invoices')}
            className={`px-8 py-3.5 rounded-full text-sm font-bold transition-all duration-300 flex items-center gap-2 ${activeSubTab === 'invoices' ? 'bg-kandura-brownDark text-white shadow-md' : 'text-gray-500 hover:text-kandura-brownDark'}`}
          >
            <FileText className="w-4 h-4" /> {t('finance.tabs.invoices')}
          </button>
        </div>
      </div>

      <div className="bg-white/80 backdrop-blur-xl rounded-[3rem] shadow-[0_15px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-8 sm:p-12 min-h-[500px]">

        {activeSubTab === 'wallet' && walletLoadError && (
          <div role="alert" className="mx-auto max-w-2xl rounded-2xl border border-red-100 bg-red-50 p-6 text-center text-red-700">
            {t('finance.feedback.loadError', 'تعذر تحميل رصيد المحفظة. يرجى المحاولة مجدداً.')}
          </div>
        )}

        {activeSubTab === 'wallet' && wallet && (
          <div className="space-y-12 animate-in fade-in slide-in-from-left-4 duration-500">

            {/* The Black Card (Wallet UI) */}
            <div className="max-w-2xl mx-auto">
              <div className="bg-kandura-brownDark rounded-[2.5rem] p-10 sm:p-12 text-white relative overflow-hidden shadow-[0_20px_50px_-10px_rgba(42,26,23,0.5)] group">
                  {/* Card Gloss & Texture */}
                  <div className="absolute inset-0 opacity-20 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-kandura-gold via-transparent to-transparent"></div>
                  <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10 mix-blend-overlay"></div>

                  {/* Decorative Elements */}
                  <Shield className="absolute -left-6 -bottom-6 w-48 h-48 text-white/[0.03] -rotate-12 pointer-events-none" />

                  <div className="relative z-10 flex flex-col h-full justify-between gap-12">
                    <div className="flex justify-between items-start">
                      <div>
                        <p className="text-kandura-gold text-xs font-bold tracking-widest uppercase mb-2">{t('finance.wallet.availableBalance')}</p>
                        <h2 className="text-5xl font-serif font-bold tracking-tight text-white drop-shadow-sm" dir="ltr">
                          {wallet.formatted_balance || t('finance.wallet.defaultBalance')}
                        </h2>
                      </div>
                      <div className="w-12 h-12 bg-white/10 backdrop-blur-md rounded-xl flex items-center justify-center border border-white/20 shadow-inner">
                        <Wallet className="w-6 h-6 text-kandura-gold" strokeWidth={1.5} />
                      </div>
                    </div>

                    <div className="flex justify-between items-end border-t border-white/10 pt-6">
                      <div>
                        <p className="text-white/50 text-[10px] uppercase tracking-widest font-bold mb-1">{t('finance.wallet.validForUse')}</p>
                        <p className="text-white/80 text-xs font-serif tracking-wider">KANDURA ATELIER</p>
                      </div>
                      {wallet.last_updated && (
                        <p className="text-kandura-gold/70 text-xs font-medium flex items-center gap-1.5">
                          <Clock className="w-3.5 h-3.5" /> {t('finance.wallet.lastUpdated')}: {wallet.last_updated}
                        </p>
                      )}
                    </div>
                  </div>
              </div>
            </div>

            {/* Optional: Placeholder for recent transactions if needed in future */}
            <div className="text-center pt-8 border-t border-gray-100">
               <p className="text-gray-400 font-light">{t('finance.wallet.autoUseNote')}</p>
            </div>
          </div>
        )}

        {activeSubTab === 'invoices' && (
          <div className="animate-in fade-in slide-in-from-right-4 duration-500 max-w-4xl mx-auto">
            {invoiceLoadError ? (
              <div role="alert" className="rounded-2xl border border-red-100 bg-red-50 p-6 text-center text-red-700">
                {t('finance.feedback.invoiceLoadError', 'تعذر تحميل الفواتير. يرجى المحاولة مجدداً.')}
              </div>
            ) : invoices.length === 0 ? (
                <div className="text-center py-20 bg-[#FDFCFB] rounded-[2.5rem] border border-dashed border-gray-200">
                  <div className="w-24 h-24 bg-[#F5F0E8] rounded-full flex items-center justify-center mx-auto mb-6">
                    <FileText className="w-10 h-10 text-kandura-brownDark/30" strokeWidth={1} />
                  </div>
                  <h3 className="text-2xl font-serif font-bold text-kandura-brownDark mb-2">{t('finance.invoices.empty.title')}</h3>
                  <p className="text-gray-500 font-light">{t('finance.invoices.empty.desc')}</p>
                </div>
            ) : (
                <div className="space-y-4">
                  {invoices.map((inv, idx) => (
                    <div key={inv.id} className="group bg-[#FDFCFB] hover:bg-white border border-gray-100 hover:border-kandura-gold/30 rounded-[1.5rem] p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 transition-all duration-300 hover:shadow-[0_15px_30px_-10px_rgba(62,39,35,0.08)] animate-in fade-in slide-in-from-bottom-4 fill-mode-both" style={{ animationDelay: `${idx * 100}ms` }}>

                      <div className="flex items-center gap-5">
                        <div className="w-14 h-14 bg-[#F5F0E8] rounded-2xl flex items-center justify-center shrink-0 text-kandura-brownDark group-hover:bg-kandura-brownDark group-hover:text-kandura-gold transition-colors duration-300 shadow-inner">
                          <FileText className="w-6 h-6" strokeWidth={1.5} />
                        </div>
                        <div>
                          <div className="flex items-center gap-3 mb-1">
                            <h4 className="font-bold text-lg text-kandura-brownDark">{inv.invoice_number}</h4>
                            <span className="text-[10px] bg-gray-100 text-gray-500 px-2 py-0.5 rounded-md font-bold tracking-wider uppercase">{t('finance.invoices.card.taxInvoice')}</span>
                          </div>
                          <p className="text-sm text-gray-400 flex items-center gap-2">
                            <Clock className="w-3.5 h-3.5" /> {inv.issued_date}
                          </p>
                        </div>
                      </div>

                      <div className="flex items-center justify-between w-full sm:w-auto gap-6 sm:gap-8 pt-4 sm:pt-0 border-t sm:border-0 border-gray-100">
                        <div className="rtl:text-right ltr:text-left">
                          <span className="block text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-0.5">{t('finance.invoices.card.totalValue')}</span>
                          <span className="font-serif font-bold text-2xl text-kandura-brownDark" dir="ltr">{inv.total_amount} <span className="text-sm font-sans font-normal text-gray-500">{inv.currency}</span></span>
                        </div>
                        <button
                          onClick={() => handleDownloadInvoice(inv.id, inv.invoice_number)}
                          className="w-12 h-12 rounded-xl bg-gray-50 text-gray-500 hover:bg-kandura-brownDark hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm hover:shadow-lg hover:-translate-y-1"
                          title={t('finance.invoices.card.downloadTooltip')}
                        >
                          <Download className="w-5 h-5" />
                        </button>
                      </div>

                    </div>
                  ))}
                </div>
            )}
          </div>
        )}
      </div>
    </div>
  );
};
