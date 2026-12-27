import React, { useState, useEffect, useMemo } from 'react';
import { CheckCircle2, Loader2, Shirt, Palette, Scissors, Ruler, ChevronRight, AlertCircle, RefreshCw, Check, ImagePlus, X, Sparkles } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { designService, checkoutService, sizeService } from '../../services/api';
import { useCart } from '../../contexts/CartContext';
import { FieldError } from '../../components/ui/FieldError';
import { useTranslation } from 'react-i18next'; // 🚀 استدعاء الترجمة



// تأثير التحميل الفاخر للأزرار
const ButtonLoader = () => (
  <div className="dots-loader"><span></span><span></span><span></span></div>
);

export const ManualBuilder = () => {
  const { t, i18n } = useTranslation(); // 🚀 تعريف الترجمة واللغة الحالية
  const lng = i18n.language?.split('-')[0] || 'ar'; // لمعرفة اللغة لتوليد الأسماء الديناميكية

  const { addToCart } = useCart();
  const navigate = useNavigate();
  const [basePrice, setBasePrice] = useState(150);
  const [sizes, setSizes] = useState([]);

  const [currentStep, setCurrentStep] = useState(1);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isLoadingOptions, setIsLoadingOptions] = useState(true);
  const [fetchError, setFetchError] = useState(false);
  const [apiErrors, setApiErrors] = useState({});
  const [feedbackMsg, setFeedbackMsg] = useState(null);

  const [measurementType, setMeasurementType] = useState('standard');
  const [customMeasurements, setCustomMeasurements] = useState({ length: '', chest: '', shoulder: '', sleeve: '', neck: '' });
  const [isMeasurementsLoaded, setIsMeasurementsLoaded] = useState(false);

  const [fetchedOptions, setFetchedOptions] = useState({ COLOR: [], FABRIC: [], COLLAR: [], SLEEVE: [], BUTTON: [] });
  const [design, setDesign] = useState({
    name: '', description: '', size_id: null, is_public: false, images: [],
    options: { COLOR: null, FABRIC: null, COLLAR: null, SLEEVE: null, BUTTON: null }
  });

  const showFeedback = (text, type = 'error') => {
    setFeedbackMsg({ text, type });
    setTimeout(() => setFeedbackMsg(null), 4000);
  };

  // 🚀 التصميم الاستباقي: جلب المقاسات المحفوظة عند فتح الصفحة
  useEffect(() => {
    const savedMeasurements = localStorage.getItem('kandura_custom_measurements');
    if (savedMeasurements) {
      setCustomMeasurements(JSON.parse(savedMeasurements));
      setIsMeasurementsLoaded(true);
    }
  }, []);

  const fetchOptions = async () => {
    setIsLoadingOptions(true);
    setFetchError(false);
    try {
      const [res, configRes, sizesRes] = await Promise.all([
        designService.getOptions(),
        checkoutService.getConfig().catch(() => null),
        sizeService.getSizes().catch(() => ({ data: [] })),
      ]);
      const sizeList = Array.isArray(sizesRes.data) ? sizesRes.data : (sizesRes.data?.data || []);
      setSizes(sizeList);
      if (configRes?.data?.design_base_price !== undefined) {
        setBasePrice(Number(configRes.data.design_base_price));
      }
      let rawData = Array.isArray(res.data) ? res.data : Array.isArray(res.data?.data) ? res.data.data : res.data?.data?.data || [];
      const grouped = { COLOR: [], FABRIC: [], COLLAR: [], SLEEVE: [], BUTTON: [] };
      rawData.forEach(opt => {
        if (!opt || !opt.type) return;
        const typeKey = (typeof opt.type === 'object' ? (opt.type.value || opt.type.name) : String(opt.type)).toUpperCase();
        if (grouped[typeKey]) grouped[typeKey].push(opt);
      });
      setFetchedOptions(grouped);
    } catch (err) {
      setFetchError(true);
    } finally {
      setIsLoadingOptions(false);
    }
  };

  useEffect(() => { fetchOptions(); }, []);

  const totalPrice = useMemo(() => {
    let extra = 0;
    Object.values(design.options).forEach(opt => { if (opt) extra += Number(opt.price_adjustment); });
    return basePrice + extra;
  }, [design.options, basePrice]);

  const canGoNext = () => {
    if (currentStep === 1) return design.options.FABRIC && design.options.COLOR;
    if (currentStep === 2) return design.options.COLLAR && design.options.SLEEVE && design.options.BUTTON;
    if (currentStep === 3) return measurementType === 'standard' ? design.size_id : Object.values(customMeasurements).every(val => val !== '');
    return true;
  };

  const handleSubmit = async () => {
    if (!design.name || (measurementType === 'standard' && !design.size_id)) {
      return showFeedback(t('builder.feedback.missingData'));
    }

    setIsSubmitting(true);
    setApiErrors({});

    // 🚀 التصميم الاستباقي: حفظ المقاسات المخصصة للمرات القادمة
    if (measurementType === 'custom') {
      localStorage.setItem('kandura_custom_measurements', JSON.stringify(customMeasurements));
    }

    const selectedOptionIds = Object.values(design.options).filter(opt => opt !== null && opt.id !== undefined).map(opt => Number(opt.id));
    const payload = {
      name: { ar: design.name, en: design.name },
      description: { ar: design.description || '', en: design.description || '' },
      size_id: measurementType === 'standard' ? Number(design.size_id.id) : null,
      measurements: measurementType === 'custom' ? customMeasurements : null,
      is_public: design.is_public,
      options: selectedOptionIds,
      images: design.images || []
    };

    try {
      const res = await designService.createDesign(payload);
      const createdDesign = res.data;
      if (!createdDesign?.id) {
        throw new Error('The API did not return the created design.');
      }
      const cartPrice = Number(createdDesign.total_price ?? createdDesign.price?.amount ?? totalPrice);

      // التسمية الديناميكية للإشعار
      const fabricName = design.options.FABRIC?.name?.[lng] || design.options.FABRIC?.name?.ar || '';
      const sizeLabel = measurementType === 'standard' ? design.size_id.code : t('builder.summary.customSize');

      addToCart({
        design_id: createdDesign.id,
        name: createdDesign.name?.[lng] || createdDesign.name?.ar || design.name,
        price: cartPrice,
        displayDetails: `${fabricName} - ${t('builder.summary.sizePrefix')} ${sizeLabel}`,
        size_id: measurementType === 'standard' ? Number(design.size_id.id) : null,
        options: selectedOptionIds,
        image: createdDesign.media?.[0]?.file_url || createdDesign.media?.[0]?.url || null
      });
      showFeedback(t('builder.feedback.success'), 'success');
      setTimeout(() => navigate('/cart'), 1500);
    } catch (err) {
      err.status === 422 ? setApiErrors(err.errors) : showFeedback(t('builder.feedback.error'));
    } finally {
      setIsSubmitting(false);
    }
  };

  const renderOptionGrid = (optionsList, typeKey) => (
    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      {optionsList.map(opt => {
        const isSelected = design.options[typeKey]?.id === opt.id;
        const imageUrl = opt.image_url || opt.image;
        const optName = opt.name?.[lng] || opt.name?.ar || opt.name;
        return (
          <button key={opt.id} onClick={() => setDesign(p => ({...p, options:{...p.options, [typeKey]: opt}}))} className={`relative p-4 rounded-[2rem] border-2 rtl:text-right ltr:text-left transition-all duration-500 group overflow-hidden flex flex-col ${isSelected ? 'border-kandura-gold bg-kandura-gold/5 shadow-[0_15px_30px_-10px_rgba(212,175,55,0.3)] scale-[1.02]' : 'border-white bg-[#FDFCFB] hover:border-kandura-gold/30 hover:shadow-[0_20px_40px_-15px_rgba(62,39,35,0.1)] hover:-translate-y-1.5'}`}>
            {isSelected && <div className="absolute top-6 rtl:left-6 ltr:right-6 w-8 h-8 bg-kandura-gold rounded-full flex items-center justify-center z-20 animate-in zoom-in shadow-lg"><Check className="w-5 h-5 text-white" strokeWidth={2.5} /></div>}
            {imageUrl ? (
              <div className="w-full h-56 sm:h-64 mb-5 rounded-[1.5rem] overflow-hidden bg-[#F5F0E8] relative shadow-inner"><img src={imageUrl} alt={optName} className="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110" /><div className="absolute inset-0 bg-gradient-to-t from-kandura-brownDark/50 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div></div>
            ) : (
              <div className="w-full h-56 sm:h-64 mb-5 rounded-[1.5rem] bg-gradient-to-br from-[#F5F0E8] to-white flex items-center justify-center border border-gray-50 shadow-inner"><Palette className="w-12 h-12 text-kandura-brownDark/10" strokeWidth={1} /></div>
            )}
            <div className="flex flex-col relative z-10 px-2">
              <span className={`font-serif font-bold text-lg transition-colors ${isSelected ? 'text-kandura-brownDark' : 'text-gray-700 group-hover:text-kandura-brownDark'}`}>{optName}</span>
              {opt.price_adjustment > 0 ? <span className="text-sm text-kandura-gold mt-2 font-bold tracking-wider" dir="ltr">+{opt.price_adjustment} {t('builder.common.currency')}</span> : <span className="text-sm text-gray-400 mt-2 font-medium tracking-wider">{t('builder.options.included')}</span>}
            </div>
          </button>
        );
      })}
    </div>
  );

  const StepIndicator = ({ step, icon: Icon, label }) => {
    const isCompleted = currentStep > step;
    const isActive = currentStep === step;
    return (
      <div className={`flex flex-col items-center gap-3 relative z-10 w-24`}>
        <div className={`w-14 h-14 rounded-full flex items-center justify-center border-2 transition-all duration-500 shadow-sm ${isActive ? 'border-kandura-gold bg-kandura-gold text-white scale-110' : isCompleted ? 'border-kandura-brownDark bg-kandura-brownDark text-white' : 'border-white bg-[#FDFCFB] text-gray-300'}`}>
          {isCompleted ? <Check className="w-6 h-6" /> : <Icon className="w-6 h-6" strokeWidth={1.5} />}
        </div>
        <span className={`font-bold text-sm tracking-wide transition-colors ${isActive ? 'text-kandura-gold' : isCompleted ? 'text-kandura-brownDark' : 'text-gray-400'}`}>{label}</span>
      </div>
    );
  };

  const SummaryRow = ({ label, value }) => (
    <div className="flex justify-between items-end py-3 border-b border-white/10 last:border-0"><span className="text-gray-400 text-sm tracking-wider">{label}</span><span className="font-bold text-sm text-white rtl:text-left ltr:text-right">{value || '-'}</span></div>
  );

  if (isLoadingOptions) return (
    <div className="flex flex-col justify-center min-h-[70vh] items-center space-y-6">
      <div className="w-16 h-16 rounded-full bg-gradient-to-br from-kandura-gold to-white shadow-xl loader-monogram flex items-center justify-center text-kandura-brownDark font-serif text-xl font-bold">K</div>
      <p className="text-kandura-gold font-bold tracking-widest text-xs uppercase animate-pulse">{t('builder.loading.preparing')}</p>
    </div>
  );

  if (fetchError) return (
    <div className="bg-white rounded-[2.5rem] shadow-sm border border-red-50 p-16 text-center animate-in zoom-in-95 max-w-lg mx-auto">
      <AlertCircle className="w-16 h-16 text-red-400 mx-auto mb-6" strokeWidth={1} />
      <h3 className="text-2xl font-serif font-bold text-kandura-brownDark mb-3">{t('builder.error.title')}</h3>
      <p className="text-gray-500 mb-8 font-light">{t('builder.error.desc')}</p>
      <button onClick={fetchOptions} className="bg-kandura-brownDark text-white px-8 py-4 rounded-2xl font-bold flex items-center gap-3 mx-auto shadow-lg hover:bg-kandura-brown transition-colors">
        <RefreshCw className="w-5 h-5" /> {t('builder.error.retryBtn')}
      </button>
    </div>
  );

  return (
    <div className="relative animate-in fade-in duration-700">
      {feedbackMsg && (
        <div className={`fixed top-24 left-1/2 -translate-x-1/2 px-6 py-4 rounded-full shadow-2xl z-50 text-sm font-bold transition-all animate-in fade-in slide-in-from-top-8 flex items-center gap-3 ${feedbackMsg.type === 'error' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-kandura-brownDark text-kandura-gold border border-kandura-gold/20'}`}>
          <Sparkles className="w-4 h-4" /> {feedbackMsg.text}
        </div>
      )}

      {/* Progress Bar */}
      <div className="max-w-4xl mx-auto mb-20 relative pt-4 hidden md:block">
        <div className="absolute top-11 left-12 right-12 h-0.5 bg-[#FDFCFB] border-t border-dashed border-gray-300 -z-0"></div>
        <div className={`absolute top-11 rtl:right-12 ltr:left-12 h-0.5 bg-kandura-gold shadow-[0_0_10px_rgba(212,175,55,0.5)] transition-all duration-700 -z-0`} style={{ width: `${((currentStep - 1) / 3) * 100}%` }}></div>
        <div className="flex justify-between relative px-6">
          <StepIndicator step={1} icon={Palette} label={t('builder.steps.fabric')} />
          <StepIndicator step={2} icon={Scissors} label={t('builder.steps.details')} />
          <StepIndicator step={3} icon={Ruler} label={t('builder.steps.size')} />
          <StepIndicator step={4} icon={CheckCircle2} label={t('builder.steps.confirm')} />
        </div>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-12 gap-12 items-start">
        {/* Main Content Area */}
        <div className="xl:col-span-8 mb-32 xl:mb-0 min-h-[600px]">

          {currentStep === 1 && (
            <div className="space-y-16 animate-in slide-in-from-right-8 fade-in duration-500">
              <div><h3 className="text-3xl font-serif font-bold mb-8 text-kandura-brownDark flex items-center gap-4"><span className="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-lg text-kandura-gold">1</span> {t('builder.headings.baseFabric')}</h3>{renderOptionGrid(fetchedOptions.FABRIC, 'FABRIC')}</div>
              <div className="w-full h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>
              <div><h3 className="text-3xl font-serif font-bold mb-8 text-kandura-brownDark flex items-center gap-4"><span className="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-lg text-kandura-gold">2</span> {t('builder.headings.colorTone')}</h3>{renderOptionGrid(fetchedOptions.COLOR, 'COLOR')}</div>
            </div>
          )}

          {currentStep === 2 && (
            <div className="space-y-16 animate-in slide-in-from-right-8 fade-in duration-500">
              <div><h3 className="text-3xl font-serif font-bold mb-8 text-kandura-brownDark">{t('builder.headings.collar')}</h3>{renderOptionGrid(fetchedOptions.COLLAR, 'COLLAR')}</div>
              <div className="w-full h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>
              <div><h3 className="text-3xl font-serif font-bold mb-8 text-kandura-brownDark">{t('builder.headings.sleeve')}</h3>{renderOptionGrid(fetchedOptions.SLEEVE, 'SLEEVE')}</div>
              <div className="w-full h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>
              <div><h3 className="text-3xl font-serif font-bold mb-8 text-kandura-brownDark">{t('builder.headings.button')}</h3>{renderOptionGrid(fetchedOptions.BUTTON, 'BUTTON')}</div>
            </div>
          )}

          {currentStep === 3 && (
            <div className="animate-in slide-in-from-right-8 fade-in duration-500 max-w-3xl">
              <div className="flex justify-between items-center mb-6">
                <h3 className="text-3xl font-serif font-bold text-kandura-brownDark">{t('builder.headings.measurement')}</h3>
                <div className="flex bg-[#F5F0E8] p-1.5 rounded-[1.25rem] shadow-inner">
                  <button onClick={() => setMeasurementType('standard')} className={`px-6 py-3 rounded-xl text-sm font-bold transition-all duration-300 ${measurementType === 'standard' ? 'bg-white text-kandura-brownDark shadow-sm' : 'text-gray-400 hover:text-gray-600'}`}>{t('builder.measurements.standardBtn')}</button>
                  <button onClick={() => setMeasurementType('custom')} className={`px-6 py-3 rounded-xl text-sm font-bold transition-all duration-300 ${measurementType === 'custom' ? 'bg-white text-kandura-brownDark shadow-sm' : 'text-gray-400 hover:text-gray-600'}`}>{t('builder.measurements.customBtn')}</button>
                </div>
              </div>

              {/* 🚀 Anticipatory UX Message */}
              {measurementType === 'custom' && isMeasurementsLoaded && (
                <div className="mb-8 flex items-start gap-3 bg-kandura-gold/10 border border-kandura-gold/20 p-4 rounded-2xl animate-in fade-in slide-in-from-top-4">
                  <Sparkles className="w-5 h-5 text-kandura-gold shrink-0 mt-0.5" />
                  <p className="text-sm font-bold text-kandura-brownDark">{t('builder.measurements.welcomeBackMsg')}</p>
                </div>
              )}

              {measurementType === 'standard' ? (
               <div className="grid grid-cols-2 md:grid-cols-3 gap-3 bg-[#FDFCFB] border border-gray-100 rounded-[1.5rem] p-3 shadow-inner">
  {sizes.map((size) => (
    <button key={size.id} onClick={() => setDesign(p => ({...p, size_id: size}))} className={`py-6 transition-all duration-300 flex flex-col items-center justify-center rounded-[1rem] border border-transparent ${design.size_id?.id === size.id ? 'bg-kandura-brownDark text-white shadow-lg scale-[1.02] z-10 border-kandura-brownDark' : 'text-gray-400 hover:bg-white hover:text-kandura-brownDark hover:shadow-sm hover:border-gray-100'}`}>
      <span className="font-bold text-3xl" dir="ltr">{size.code}</span>
      <span className={`text-xs font-medium mt-2 ${design.size_id?.id === size.id ? 'text-kandura-gold' : 'opacity-70'}`}>{size.name?.[lng] || size.name?.ar || size.code}</span>
    </button>
  ))}
</div>
              ) : (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                  {Object.keys(customMeasurements).map(key => {
                    return (
                      <div key={key} className="bg-[#FDFCFB] p-6 rounded-[1.5rem] border-2 border-white shadow-sm hover:border-kandura-gold/30 transition-colors">
                        <label className="block text-sm font-bold text-gray-500 mb-4">{t(`builder.measurements.fields.${key}`)} <span className="text-xs font-normal">({t('builder.measurements.cm')})</span></label>
                        <input type="number" dir="ltr" value={customMeasurements[key]} onChange={(e) => setCustomMeasurements(p => ({...p, [key]: e.target.value}))} className="w-full bg-transparent border-b-2 border-gray-200 focus:border-kandura-gold text-3xl text-kandura-brownDark font-bold text-center outline-none pb-3 transition-colors placeholder:text-gray-200" placeholder="00" />
                      </div>
                    );
                  })}
                </div>
              )}
            </div>
          )}

          {currentStep === 4 && (
             <div className="max-w-2xl space-y-12 animate-in slide-in-from-right-8 fade-in duration-500">
               <div>
                  <h3 className="text-3xl font-serif font-bold text-kandura-brownDark mb-6">{t('builder.headings.finalTouches')}</h3>
                  <label className="block text-sm font-bold text-gray-500 mb-3">{t('builder.final.nameLabel')} <span className="text-kandura-gold">*</span></label>
                  <input type="text" className="w-full px-6 py-5 rounded-[1.5rem] border-2 border-white bg-[#FDFCFB] shadow-sm outline-none focus:bg-white focus:border-kandura-gold/50 transition-all font-bold text-xl text-kandura-brownDark placeholder:text-gray-300 placeholder:font-normal" placeholder={t('builder.final.namePlaceholder')} value={design.name} onChange={e => setDesign({...design, name: e.target.value})} />
                  <FieldError error={apiErrors['name']} />
               </div>

               <div>
                 <label className="block text-sm font-bold text-gray-500 mb-4">{t('builder.final.imagesLabel')} <span className="font-normal">{t('builder.common.optional')}</span></label>
                 <div className="flex flex-wrap gap-5 items-center">
                    {design.images && Array.from(design.images).map((file, index) => (
                        <div key={index} className="relative w-32 h-40 sm:w-36 sm:h-48 rounded-2xl border-4 border-white overflow-hidden shadow-lg group">
                            <img src={URL.createObjectURL(file)} alt="preview" className="w-full h-full object-cover" />
                            <div className="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                              <button type="button" onClick={() => { const newImg = Array.from(design.images); newImg.splice(index, 1); setDesign({...design, images: newImg}); }} className="bg-red-500 text-white rounded-full p-3 hover:scale-110 transition-transform shadow-lg"><X className="w-5 h-5" /></button>
                            </div>
                        </div>
                    ))}
                    <label className="w-32 h-40 sm:w-36 sm:h-48 flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-gray-300 hover:border-kandura-gold hover:bg-kandura-gold/5 text-gray-400 hover:text-kandura-gold cursor-pointer transition-all bg-[#FDFCFB] shadow-sm">
                        <ImagePlus className="w-8 h-8 mb-3" strokeWidth={1.5} />
                        <span className="text-xs font-bold uppercase tracking-wider">{t('builder.final.attachImageBtn')}</span>
                        <input type="file" accept="image/png, image/jpeg" multiple className="hidden" onChange={(e) => { if (e.target.files) setDesign(prev => ({ ...prev, images: prev.images ? [...prev.images, ...Array.from(e.target.files)] : Array.from(e.target.files) })); }} />
                    </label>
                 </div>
               </div>

               <div className="bg-[#FDFCFB] border-2 border-white shadow-sm p-8 rounded-[1.5rem] flex items-start gap-5">
                  <div className="relative flex items-center mt-1">
                    <input type="checkbox" id="is_public" className="peer sr-only" checked={design.is_public} onChange={e => setDesign({...design, is_public: e.target.checked})} />
                    <div className="w-7 h-7 border-2 border-gray-300 rounded-lg transition-colors peer-checked:bg-kandura-gold peer-checked:border-kandura-gold flex items-center justify-center">
                      <Check className="w-4 h-4 text-white opacity-0 peer-checked:opacity-100 transition-opacity" strokeWidth={3} />
                    </div>
                  </div>
                  <div>
                     <label htmlFor="is_public" className="font-bold text-lg text-kandura-brownDark cursor-pointer block mb-2">{t('builder.final.publicToggle')}</label>
                     <p className="text-sm text-gray-500 leading-relaxed max-w-md">{t('builder.final.publicDesc')}</p>
                  </div>
               </div>
             </div>
          )}
        </div>

        {/* VIP Boutique Receipt */}
        <div className="xl:col-span-4 hidden xl:block">
          <div className="bg-kandura-brownDark rounded-[2.5rem] shadow-2xl border border-white/10 p-8 sticky top-32 overflow-hidden">
            <div className="absolute inset-0 opacity-10 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-kandura-gold to-transparent"></div>
            <div className="relative z-10">
              <div className="flex items-center gap-4 mb-10"><div className="w-12 h-12 rounded-full bg-white/10 flex items-center justify-center backdrop-blur-md shadow-inner"><Shirt className="w-6 h-6 text-kandura-gold" strokeWidth={1.5} /></div><h3 className="text-2xl font-serif font-bold text-white tracking-wide">{t('builder.summary.title')}</h3></div>
              <div className="space-y-3 mb-10">
                <SummaryRow label={t('builder.steps.fabric')} value={design.options.FABRIC?.name?.[lng] || design.options.FABRIC?.name?.ar} />
                <SummaryRow label={t('builder.headings.colorTone')} value={design.options.COLOR?.name?.[lng] || design.options.COLOR?.name?.ar} />
                <SummaryRow label={t('builder.headings.collar')} value={design.options.COLLAR?.name?.[lng] || design.options.COLLAR?.name?.ar} />
                <SummaryRow label={t('builder.headings.sleeve')} value={design.options.SLEEVE?.name?.[lng] || design.options.SLEEVE?.name?.ar} />
                <SummaryRow label={t('builder.headings.button')} value={design.options.BUTTON?.name?.[lng] || design.options.BUTTON?.name?.ar} />
                <SummaryRow label={t('builder.steps.size')} value={measurementType === 'standard' ? design.size_id?.code : t('builder.summary.customSize')} />
              </div>
              <div className="pt-8 border-t border-dashed border-white/20 mb-8"><div className="flex justify-between items-end"><span className="text-sm text-kandura-gold font-bold tracking-widest uppercase">{t('builder.summary.totalValue')}</span><span className="text-5xl font-serif font-bold text-white" dir="ltr">{totalPrice} <span className="text-base font-sans font-normal opacity-70">{t('builder.common.currency')}</span></span></div></div>
              {currentStep === 4 && (
                <button onClick={handleSubmit} disabled={isSubmitting || !design.name} className="w-full py-5 rounded-2xl bg-kandura-gold text-kandura-brownDark font-bold text-lg flex items-center justify-center gap-3 hover:bg-[#E5C158] transition-all shadow-[0_15px_30px_-10px_rgba(212,175,55,0.6)] transform hover:-translate-y-1 disabled:opacity-50 disabled:transform-none">
                  {isSubmitting ? <ButtonLoader /> : t('builder.actions.saveToCart')}
                </button>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Floating Action Bar */}
      <div className="fixed bottom-6 left-1/2 -translate-x-1/2 w-[95%] max-w-3xl bg-white/95 backdrop-blur-xl border border-white p-5 rounded-[2.5rem] flex justify-between items-center shadow-[0_20px_50px_-10px_rgba(62,39,35,0.2)] z-40">
        <div className="flex gap-5 items-center px-3">
           <div className="w-12 h-12 rounded-full bg-[#F5F0E8] flex items-center justify-center font-bold text-lg text-kandura-brownDark" dir="ltr">{currentStep}/4</div>
           <div className="xl:hidden"><span className="text-[11px] text-gray-400 block font-bold uppercase tracking-wider">{t('builder.summary.totalValue')}</span><span className="text-2xl font-bold text-kandura-brownDark leading-none" dir="ltr">{totalPrice} <span className="text-xs">{t('builder.common.currencyShort')}</span></span></div>
        </div>
        <div className="flex gap-4">
          {currentStep > 1 && <button onClick={() => setCurrentStep(p => p - 1)} className="px-6 py-4 rounded-2xl text-gray-500 font-bold hover:bg-gray-50 transition-colors">{t('builder.actions.back')}</button>}
          {currentStep < 4 ? (
            <button onClick={() => setCurrentStep(p => p + 1)} disabled={!canGoNext()} className="px-10 py-4 rounded-2xl bg-kandura-brownDark text-white font-bold text-lg hover:bg-kandura-brown transition-all shadow-xl disabled:opacity-50 flex items-center gap-3 group">
              {t('builder.actions.next')} <ChevronRight className="w-5 h-5 rtl:rotate-180 ltr:rotate-0 rtl:group-hover:-translate-x-1.5 ltr:group-hover:translate-x-1.5 transition-transform" />
            </button>
          ) : (
            <button onClick={handleSubmit} disabled={isSubmitting || !design.name} className="xl:hidden px-10 py-4 rounded-2xl bg-kandura-gold text-kandura-brownDark font-bold text-lg flex items-center justify-center min-w-[140px] hover:bg-[#E5C158] transition shadow-xl disabled:opacity-50">
              {isSubmitting ? <ButtonLoader /> : t('builder.actions.save')}
            </button>
          )}
        </div>
      </div>
    </div>
  );
};
