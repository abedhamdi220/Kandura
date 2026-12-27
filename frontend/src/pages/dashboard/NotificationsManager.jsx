import React, { useState, useEffect } from 'react';
import { Bell, Loader2, CheckCircle2, ChevronDown, Trash2, Check, Sparkles } from 'lucide-react';
import { notificationService } from '../../services/api';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة

export const NotificationsManager = () => {
  const { t } = useTranslation(); // 🚀 تعريف دالة الترجمة
  const [notifications, setNotifications] = useState([]);
  const [globalUnreadCount, setGlobalUnreadCount] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [isMarkingAll, setIsMarkingAll] = useState(false);

  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [isLoadingMore, setIsLoadingMore] = useState(false);

  useEffect(() => { fetchNotifications(1); }, []);

  const fetchNotifications = async (pageNum) => {
    pageNum === 1 ? setIsLoading(true) : setIsLoadingMore(true);
    try {
      const res = await notificationService.getNotifications({ page: pageNum });
      const newNotes = res.data?.data || res.data || [];

      setNotifications(prev => pageNum === 1 ? newNotes : [...prev, ...newNotes]);
      setGlobalUnreadCount(res.data?.unread_count || res.unread_count || 0);

      setHasMore(newNotes.length >= 15);
    } catch (err) {
      console.error(err);
    } finally {
      setIsLoading(false);
      setIsLoadingMore(false);
    }
  };

  const handleLoadMore = () => {
    const nextPage = page + 1;
    setPage(nextPage);
    fetchNotifications(nextPage);
  };

  const handleMarkAsRead = async (id) => {
    setNotifications(prev => prev.map(n => n.id === id ? { ...n, is_read: true } : n));
    setGlobalUnreadCount(prev => Math.max(0, prev - 1));
    try { await notificationService.markAsRead(id); }
    catch (e) { console.error("Failed to mark as read", e); }
  };

  const handleMarkAllAsRead = async () => {
    if (globalUnreadCount === 0) return;
    setIsMarkingAll(true);
    setNotifications(prev => prev.map(n => ({ ...n, is_read: true })));
    setGlobalUnreadCount(0);
    try { await notificationService.markAllAsRead(); }
    catch (e) { console.error(e); }
    finally { setIsMarkingAll(false); }
  };

  const handleDelete = async (id) => {
    const note = notifications.find(n => n.id === id);
    setNotifications(prev => prev.filter(n => n.id !== id));
    if (note && !note.is_read) {
      setGlobalUnreadCount(prev => Math.max(0, prev - 1));
    }
    try { await notificationService.deleteNotification(id); } catch (e) { }
  };

  return (
    <div className="bg-white/80 backdrop-blur-xl rounded-[2.5rem] shadow-[0_10px_40px_-15px_rgba(62,39,35,0.05)] border border-white p-6 sm:p-10 animate-in fade-in duration-700 min-h-[600px] max-w-[1000px] mx-auto">

      {/* Luxury Header */}
      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-10 border-b border-gray-100 pb-8 gap-6">
        <div className="flex items-center gap-5">
          <div className="relative">
             <div className="w-14 h-14 rounded-full bg-[#F5F0E8] flex items-center justify-center shadow-inner">
               <Bell className="w-6 h-6 text-kandura-brownDark" strokeWidth={1.5} />
             </div>
             {globalUnreadCount > 0 && (
               <span className="absolute -top-1 rtl:-right-1 ltr:-left-1 flex h-6 w-6">
                 <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-kandura-gold opacity-75"></span>
                 <span className="relative inline-flex rounded-full h-6 w-6 bg-kandura-gold items-center justify-center text-[11px] font-bold text-white shadow-sm">
                   {globalUnreadCount}
                 </span>
               </span>
             )}
          </div>
          <div>
            <h2 className="text-3xl font-serif font-bold text-kandura-brownDark">{t('notifications.header.title')}</h2>
            <p className="text-gray-500 font-light mt-1">{t('notifications.header.subtitle')}</p>
          </div>
        </div>

        <button
          onClick={handleMarkAllAsRead}
          disabled={globalUnreadCount === 0 || isMarkingAll}
          className="flex items-center gap-2 text-sm font-bold bg-[#FDFCFB] border border-gray-100 hover:border-kandura-gold/30 text-gray-500 hover:text-kandura-gold px-6 py-3.5 rounded-2xl transition-all disabled:opacity-50 hover:shadow-sm"
        >
          {isMarkingAll ? <Loader2 className="w-4 h-4 animate-spin" /> : <CheckCircle2 className="w-4 h-4" />}
          {t('notifications.header.markAllRead')}
        </button>
      </div>

      {isLoading ? (
        // Luxury Skeleton Loader
        <div className="space-y-4">
          {[1, 2, 3, 4].map(i => (
            <div key={i} className="h-28 bg-[#FDFCFB] rounded-[1.5rem] border border-gray-50 animate-pulse flex items-center p-6 gap-6">
               <div className="w-12 h-12 rounded-full bg-[#F5F0E8] shrink-0"></div>
               <div className="flex-1 space-y-3">
                 <div className="h-4 bg-gray-100 rounded-md w-1/4"></div>
                 <div className="h-3 bg-gray-50 rounded-md w-1/2"></div>
               </div>
            </div>
          ))}
        </div>
      ) : (
        <div className="space-y-4">
          {notifications.map((note, idx) => (
            <div
              key={note.id}
              className={`group relative p-6 rounded-[1.5rem] border transition-all duration-500 flex gap-5 overflow-hidden animate-in fade-in slide-in-from-bottom-4 fill-mode-both ${
                note.is_read
                  ? 'border-transparent bg-white opacity-80 hover:opacity-100 hover:shadow-[0_10px_20px_-10px_rgba(0,0,0,0.03)]'
                  : 'border-kandura-gold/20 bg-[#FDFCFB] shadow-sm hover:shadow-[0_10px_30px_-10px_rgba(212,175,55,0.15)]'
              }`}
              style={{ animationDelay: `${idx * 100}ms` }}
            >
              {/* Unread Indicator (Thread style) */}
              {!note.is_read && (
                <div className="absolute rtl:right-0 ltr:left-0 top-1/2 -translate-y-1/2 w-1 h-12 bg-gradient-to-b from-kandura-gold to-kandura-goldDark rtl:rounded-l-full ltr:rounded-r-full"></div>
              )}

              {/* Icon */}
              <div className={`w-12 h-12 rounded-full flex items-center justify-center shrink-0 transition-colors duration-300 ${
                note.is_read ? 'bg-gray-50 text-gray-400' : 'bg-kandura-gold/10 text-kandura-gold'
              }`}>
                {note.is_read ? <Check className="w-5 h-5" strokeWidth={1.5} /> : <Sparkles className="w-5 h-5" strokeWidth={1.5} />}
              </div>

              {/* Content */}
              <div className="flex-1 min-w-0 pr-2">
                <div className="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-1 sm:gap-4 mb-2">
                  <h4 className={`font-bold text-lg truncate ${note.is_read ? 'text-gray-600' : 'text-kandura-brownDark'}`}>
                    {note.title}
                  </h4>
                  <span className="text-[11px] font-bold text-gray-400 tracking-wider uppercase shrink-0">
                    {note.human_time}
                  </span>
                </div>
                <p className={`text-sm leading-relaxed ${note.is_read ? 'text-gray-400' : 'text-gray-600'}`}>
                  {note.message}
                </p>
              </div>

              {/* Actions (Hover Reveal) */}
              <div className="flex flex-col gap-2 shrink-0 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity duration-300 items-end justify-center rtl:border-r ltr:border-l border-gray-100 rtl:pr-4 ltr:pl-4">
                {!note.is_read && (
                  <button
                    onClick={() => handleMarkAsRead(note.id)}
                    className="p-2 text-gray-400 hover:text-kandura-gold hover:bg-kandura-gold/10 rounded-xl transition-all"
                    title={t('notifications.actions.markReadTooltip')}
                  >
                    <CheckCircle2 className="w-5 h-5" />
                  </button>
                )}
                <button
                  onClick={() => handleDelete(note.id)}
                  className="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all"
                  title={t('notifications.actions.deleteTooltip')}
                >
                  <Trash2 className="w-5 h-5" />
                </button>
              </div>
            </div>
          ))}

          {/* Empty State */}
          {notifications.length === 0 && (
            <div className="text-center py-20 bg-[#FDFCFB] rounded-[2rem] border border-dashed border-gray-200">
              <div className="w-20 h-20 bg-[#F5F0E8] rounded-full flex items-center justify-center mx-auto mb-6">
                 <Bell className="w-8 h-8 text-kandura-brownDark/30" strokeWidth={1} />
              </div>
              <h3 className="text-2xl font-serif font-bold text-kandura-brownDark mb-2">{t('notifications.empty.title')}</h3>
              <p className="text-gray-500 font-light">{t('notifications.empty.subtitle')}</p>
            </div>
          )}
        </div>
      )}

      {/* Pagination Load More */}
      {hasMore && notifications.length > 0 && (
        <div className="mt-10 flex justify-center pb-4">
          <button
            onClick={handleLoadMore}
            disabled={isLoadingMore}
            className="flex items-center gap-3 text-sm font-bold text-kandura-brownDark bg-[#FDFCFB] border-2 border-white shadow-sm hover:shadow-md hover:border-kandura-gold/20 px-8 py-4 rounded-2xl transition-all disabled:opacity-50 group"
          >
            {isLoadingMore ? (
              <Loader2 className="w-5 h-5 animate-spin text-kandura-gold" />
            ) : (
              <ChevronDown className="w-5 h-5 text-kandura-gold group-hover:translate-y-1 transition-transform" />
            )}
            {t('notifications.loadMore')}
          </button>
        </div>
      )}
    </div>
  );
};
