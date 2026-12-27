import React, { useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { ArrowLeft, Sparkles, Scissors, Ruler, Shirt, CheckCircle2, Quote, ArrowUpRight, Mail, Play } from 'lucide-react';
import { useTranslation } from 'react-i18next'; // 🚀 إضافة مكتبة الترجمة

export const LandingPage = () => {
  const { t } = useTranslation(); // 🚀 استدعاء دالة الترجمة
  const [hoveredStep, setHoveredStep] = useState(1);
  const location = useLocation();

  const steps = [
    { id: 1, num: '01', title: t('landing.steps.step1.title'), desc: t('landing.steps.step1.desc'), icon: Shirt },
    { id: 2, num: '02', title: t('landing.steps.step2.title'), desc: t('landing.steps.step2.desc'), icon: Scissors },
    { id: 3, num: '03', title: t('landing.steps.step3.title'), desc: t('landing.steps.step3.desc'), icon: Ruler },
    { id: 4, num: '04', title: t('landing.steps.step4.title'), desc: t('landing.steps.step4.desc'), icon: CheckCircle2 },
  ];

  return (
    <div className="w-full bg-[#F5F0E8] font-sans text-kandura-brownDark overflow-hidden selection:bg-kandura-gold/20 relative">

      {/* 🌟 Premium Grain Texture Overlay (The Matte Magazine Feel) */}
      <div className="pointer-events-none fixed inset-0 z-50 opacity-[0.04] mix-blend-multiply" style={{ backgroundImage: 'url("data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noiseFilter%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.85%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noiseFilter)%22/%3E%3C/svg%3E")' }}></div>

      {/* 1. Avant-Garde Hero Section */}
      <section className="relative min-h-[100vh] flex flex-col items-center justify-center pt-24 pb-12 px-6">

        {/* Massive Background Outline Text */}
        <div className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-[60%] w-full overflow-hidden flex justify-center pointer-events-none select-none z-0">
          <h1 className="text-[18vw] font-serif font-black whitespace-nowrap leading-none text-transparent opacity-30" style={{ WebkitTextStroke: '2px #D4AF37' }}>
            ATELIER
          </h1>
        </div>

        <div className="max-w-[1400px] w-full mx-auto relative z-10 flex flex-col items-center">

          <div className="animate-in fade-in slide-in-from-bottom-12 duration-1000 flex flex-col items-center text-center">
            <div className="inline-flex items-center gap-3 px-6 py-2 rounded-full border border-kandura-brownDark/20 bg-white/30 backdrop-blur-md mb-8 group cursor-pointer hover:bg-white/60 transition-all duration-500">
              <Sparkles className="w-4 h-4 text-kandura-gold group-hover:rotate-180 transition-transform duration-700" />
              <span className="text-xs font-bold tracking-[0.2em] uppercase text-kandura-brownDark">{t('landing.hero.badge')}</span>
            </div>

            <h2 className="text-6xl md:text-8xl lg:text-[8rem] font-serif font-bold leading-[1] mb-6 relative text-kandura-brownDark drop-shadow-2xl">
              {t('landing.hero.titleMain')}
              <span className="absolute -bottom-6 left-1/2 -translate-x-1/2 text-3xl md:text-5xl lg:text-6xl text-transparent bg-clip-text bg-gradient-to-r from-kandura-gold to-kandura-goldDark italic font-light tracking-wide whitespace-nowrap">
                {t('landing.hero.titleSub')}
              </span>
            </h2>
          </div>

          {/* Floating Glass Video/Image Reel */}
          <div className="w-full max-w-5xl mt-24 relative animate-in fade-in zoom-in-95 duration-1000 delay-300">
            {/* Spinning Brand Seal */}
            <div className="absolute -top-16 -left-10 md:-left-16 w-36 h-36 bg-[#FDFCFB]/80 backdrop-blur-md rounded-full shadow-2xl hidden md:flex items-center justify-center z-30 border border-white/50 group cursor-pointer hover:scale-105 transition-transform duration-500">
              <div className="animate-[spin_15s_linear_infinite] absolute inset-0 flex items-center justify-center">
                <svg viewBox="0 0 100 100" className="w-28 h-28 overflow-visible">
                  <path id="circlePath2" d="M 50, 50 m -37, 0 a 37,37 0 1,1 74,0 a 37,37 0 1,1 -74,0" fill="none" />
                  <text className="text-[10px] font-bold fill-kandura-brownDark uppercase tracking-widest">
                    <textPath href="#circlePath2" startOffset="0%">{t('landing.hero.seal')}</textPath>
                  </text>
                </svg>
              </div>
              <div className="w-12 h-12 bg-kandura-gold rounded-full flex items-center justify-center text-white shadow-inner z-10 relative">
                <Play className="w-4 h-4 ml-1" fill="currentColor" />
              </div>
            </div>

            {/* The Main Arch Window */}
            <div className="w-full aspect-[4/3] md:aspect-[21/9] bg-white rounded-t-[50vw] rounded-b-[4rem] shadow-[0_40px_80px_-20px_rgba(62,39,35,0.2)] overflow-hidden relative border-[12px] border-white/80 group">
              <div className="absolute inset-0 bg-gradient-to-br from-[#F5F0E8] via-white to-kandura-gold/10 group-hover:scale-105 transition-transform duration-[2s] ease-out"></div>
              {/* Abstract Fabric Graphic */}
              <div className="absolute inset-0 opacity-40 mix-blend-multiply flex items-center justify-center bg-[url('https://www.transparenttextures.com/patterns/white-diamond.png')]">
                 <Shirt className="w-48 h-48 text-kandura-brownDark/10 transform -rotate-12 group-hover:rotate-0 transition-transform duration-[2s] ease-out" strokeWidth={0.5} />
              </div>
              <div className="absolute inset-0 bg-kandura-brownDark/30 opacity-0 group-hover:opacity-100 transition-opacity duration-700 flex items-center justify-center backdrop-blur-sm">
                 <Link to="/builder" className="bg-white/90 backdrop-blur-md text-kandura-brownDark px-10 py-5 rounded-full font-bold shadow-[0_20px_40px_rgba(0,0,0,0.2)] flex items-center gap-3 transform translate-y-12 group-hover:translate-y-0 transition-all duration-700 ease-[cubic-bezier(0.34,1.56,0.64,1)]">
                   {t('landing.hero.enterAtelier')} <ArrowLeft className="w-5 h-5 text-kandura-gold" />
                 </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 2. The Outline Marquee (شريط نصوص مفرغة وصلبة متبادلة) */}
      <section className="py-10 bg-kandura-brownDark overflow-hidden rotate-2 scale-110 -mx-10 mt-10 mb-32 shadow-2xl relative z-20">
        <div className="flex whitespace-nowrap animate-[marquee_25s_linear_infinite]">
          {[...Array(5)].map((_, i) => (
            <div key={i} className="flex items-center gap-8 px-6 text-4xl md:text-6xl font-serif font-black uppercase italic tracking-widest">
              <span className="text-kandura-gold">{t('landing.marquee.text1')}</span>
              <span className="text-transparent" style={{ WebkitTextStroke: '1.5px rgba(255,255,255,0.5)' }}>{t('landing.marquee.text2')}</span>
              <span className="text-white">{t('landing.marquee.text3')}</span>
              <span className="text-transparent" style={{ WebkitTextStroke: '1.5px #D4AF37' }}>{t('landing.marquee.text4')}</span>
            </div>
          ))}
        </div>
      </section>

      {/* 3. The Editorial Moodboard (شبكة المزاج التحريرية - كسر الجمود) */}
      <section className="py-32 relative z-10">
        <div className="max-w-[1400px] mx-auto px-6 lg:px-12">
          <div className="flex flex-col md:flex-row justify-between items-end mb-20 gap-8">
            <h2 className="text-5xl md:text-7xl font-serif font-bold text-kandura-brownDark leading-[1.1]">
              {t('landing.editorial.titleMain')}<br />
              <span className="text-kandura-gold italic font-light">{t('landing.editorial.titleSub')}</span>
            </h2>
            <p className="text-lg text-gray-500 font-light max-w-md leading-relaxed">
              {t('landing.editorial.desc')}
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-12 gap-6 h-auto md:h-[600px]">
            {/* The Tall Pillar */}
            <div className="md:col-span-4 bg-kandura-brownDark rounded-[3rem] p-10 flex flex-col justify-between text-white overflow-hidden relative group h-[400px] md:h-full">
              <div className="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-20 mix-blend-overlay group-hover:scale-110 transition-transform duration-[3s]"></div>
              <div className="relative z-10">
                <span className="text-kandura-gold font-bold tracking-widest text-xs uppercase mb-4 block">{t('landing.editorial.card1.badge')}</span>
                <h3 className="text-4xl font-serif mb-4">{t('landing.editorial.card1.titleLine1')}<br/>{t('landing.editorial.card1.titleLine2')}</h3>
              </div>
              <p className="relative z-10 text-gray-400 font-light leading-relaxed">{t('landing.editorial.card1.desc')}</p>
            </div>

            <div className="md:col-span-8 grid grid-rows-2 gap-6 h-[600px] md:h-full">
              {/* The Wide Glass Card */}
              <div className="bg-white/60 backdrop-blur-xl border border-white rounded-[3rem] p-10 flex flex-col justify-center shadow-[0_20px_50px_-10px_rgba(62,39,35,0.05)] relative overflow-hidden group">
                <div className="absolute right-0 top-0 w-64 h-64 bg-kandura-gold/10 rounded-full blur-[80px] group-hover:bg-kandura-gold/20 transition-colors duration-1000"></div>
                <div className="relative z-10 flex justify-between items-end">
                  <div>
                    <span className="text-kandura-gold font-bold tracking-widest text-xs uppercase mb-4 block">{t('landing.editorial.card2.badge')}</span>
                    <h3 className="text-4xl font-serif text-kandura-brownDark">{t('landing.editorial.card2.title')}</h3>
                    <p className="text-gray-500 font-light mt-4 max-w-sm">{t('landing.editorial.card2.desc')}</p>
                  </div>
                  <div className="w-20 h-20 bg-[#F5F0E8] rounded-full flex items-center justify-center border-4 border-white shadow-lg hidden sm:flex">
                    <Scissors className="w-8 h-8 text-kandura-gold" />
                  </div>
                </div>
              </div>

              {/* Two Bottom Cards */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-6 h-full">
                <div className="bg-kandura-gold rounded-[3rem] p-10 text-kandura-brownDark flex flex-col justify-between shadow-lg relative overflow-hidden group">
                  <div className="absolute inset-0 bg-white/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                  <span className="font-bold tracking-widest text-xs uppercase mb-4 block opacity-80">{t('landing.editorial.card3.badge')}</span>
                  <h3 className="text-3xl font-serif">{t('landing.editorial.card3.title')}</h3>
                </div>
                <div className="bg-[#FDFCFB] rounded-[3rem] p-10 border-2 border-white shadow-sm flex flex-col justify-between group hover:border-kandura-gold/30 transition-colors">
                  <span className="text-gray-400 font-bold tracking-widest text-xs uppercase mb-4 block">{t('landing.editorial.card4.badge')}</span>
                  <div>
                    <h3 className="text-3xl font-serif text-kandura-brownDark mb-2">{t('landing.editorial.card4.title')}</h3>
                    <p className="text-gray-500 font-light text-sm">{t('landing.editorial.card4.desc')}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 4. The Dark Mode Inversion (رحلة الإتقان - صدمة بصرية) */}
      <section className="py-32 bg-kandura-brownDark text-white relative z-10 transition-colors duration-1000">
        <div className="absolute inset-0 opacity-[0.03] mix-blend-overlay bg-[url('https://www.transparenttextures.com/patterns/stardust.png')]"></div>

        <div className="max-w-[1400px] mx-auto px-6 lg:px-12 relative z-10">
          <div className="mb-20 text-center">
            <h2 className="text-5xl md:text-6xl font-serif font-bold mb-6">{t('landing.journey.titleMain')} <span className="text-transparent bg-clip-text bg-gradient-to-r from-kandura-gold to-[#E5C158] italic">{t('landing.journey.titleSub')}</span></h2>
            <p className="text-xl text-gray-400 font-light max-w-2xl mx-auto">{t('landing.journey.desc')}</p>
          </div>

          <div className="flex flex-col lg:flex-row h-[600px] gap-4">
            {steps.map((step) => (
              <div
                key={step.id}
                onMouseEnter={() => setHoveredStep(step.id)}
                className={`relative rounded-[2.5rem] overflow-hidden transition-all duration-700 ease-[cubic-bezier(0.25,1,0.5,1)] cursor-pointer flex flex-col justify-end p-8 sm:p-10 border border-white/10 ${
                  hoveredStep === step.id ? 'flex-[4] bg-white/5 shadow-[0_0_50px_rgba(212,175,55,0.1)]' : 'flex-[1] bg-white/5 hover:bg-white/10'
                }`}
              >
                <div className="relative z-10 h-full flex flex-col justify-between">
                  <div className={`w-14 h-14 rounded-full flex items-center justify-center transition-all duration-700 ${hoveredStep === step.id ? 'bg-kandura-gold text-kandura-brownDark scale-110' : 'bg-white/10 text-gray-400'}`}>
                     <step.icon className="w-6 h-6" strokeWidth={1.5} />
                  </div>

                  <div className="flex items-end gap-6 relative">
                    {/* The Giant Number */}
                    <span className={`font-serif font-black text-white/5 transition-all duration-700 absolute bottom-0 left-0 leading-none ${hoveredStep === step.id ? 'text-[12rem] -translate-x-4 translate-y-10' : 'text-[6rem] -rotate-90 origin-bottom-left translate-x-4 -translate-y-4'}`}>
                      {step.num}
                    </span>

                    {/* The Text Content */}
                    <div className={`transition-all duration-700 transform origin-right relative z-10 ${hoveredStep === step.id ? 'opacity-100 translate-x-0' : 'opacity-0 translate-x-10 absolute bottom-0 pointer-events-none'}`}>
                      <h3 className="text-3xl font-serif font-bold text-white mb-3">{step.title}</h3>
                      <p className="text-gray-300 font-light text-base max-w-sm leading-relaxed">{step.desc}</p>
                    </div>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 5. The Grand Finale CTA */}
      <section className="py-40 relative z-10 px-6">
        <div className="max-w-5xl mx-auto bg-white border border-gray-100 rounded-[4rem] p-12 lg:p-24 text-center relative overflow-hidden shadow-[0_40px_100px_-20px_rgba(62,39,35,0.1)]">
           <div className="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[800px] bg-[radial-gradient(circle_at_top,_var(--tw-gradient-stops))] from-kandura-gold/10 to-transparent opacity-60"></div>

           <div className="relative z-10">
             <div className="w-20 h-20 mx-auto bg-[#F5F0E8] rounded-full flex items-center justify-center mb-8 shadow-inner">
               <Shirt className="w-10 h-10 text-kandura-gold" strokeWidth={1} />
             </div>
             <h2 className="text-5xl md:text-7xl font-serif font-bold text-kandura-brownDark mb-8 leading-[1.1]">
               {t('landing.cta.titleMain')} <span className="text-kandura-gold italic">{t('landing.cta.titleSub')}</span>
             </h2>
             <p className="text-xl text-gray-500 font-light mb-14 max-w-2xl mx-auto">
               {t('landing.cta.desc')}
             </p>
             <div className="flex flex-col sm:flex-row items-center justify-center gap-6">
                <Link to="/builder" className="w-full sm:w-auto px-14 py-6 bg-kandura-brownDark text-white rounded-[2rem] font-bold text-xl hover:bg-kandura-brown transition-all duration-500 shadow-[0_20px_40px_-10px_rgba(42,26,23,0.4)] hover:shadow-[0_25px_50px_-10px_rgba(42,26,23,0.6)] hover:-translate-y-2 flex items-center justify-center gap-3">
                  {t('landing.cta.buttonPrimary')} <ArrowLeft className="w-5 h-5 text-kandura-gold" />
                </Link>
                <Link to="/login" state={{ from: location }} className="w-full sm:w-auto px-14 py-6 bg-[#FDFCFB] border-2 border-white shadow-sm text-kandura-brownDark rounded-[2rem] font-bold text-xl hover:border-kandura-gold/30 hover:bg-white transition-all duration-500 flex items-center justify-center">
                  {t('landing.cta.buttonSecondary')}
                </Link>
             </div>
           </div>
        </div>
      </section>

      {/* 6. The Grand Footer */}
      <footer className="bg-[#1A1A1A] text-white pt-24 pb-10 relative overflow-hidden">
        <div className="absolute inset-0 opacity-5 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] mix-blend-overlay"></div>
        <div className="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-kandura-gold to-kandura-goldDark"></div>

        <div className="max-w-[1400px] mx-auto px-6 lg:px-12 relative z-10">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-16 mb-20 border-b border-white/10 pb-20">
            <div className="lg:col-span-2">
              <div className="flex items-center gap-4 mb-8">
                <div className="w-14 h-14 rounded-full bg-gradient-to-br from-kandura-gold to-kandura-goldDark flex items-center justify-center text-white font-serif font-bold text-2xl shadow-lg">K</div>
                <span className="font-serif font-bold text-4xl tracking-tight text-white">{t('landing.footer.brandName')}</span>
              </div>
              <p className="text-gray-400 font-light leading-relaxed max-w-md mb-10 text-lg">
                {t('landing.footer.brandDesc')}
              </p>
            </div>

            <div>
              <h4 className="text-lg font-bold mb-8 text-white uppercase tracking-widest">{t('landing.footer.exploreTitle')}</h4>
              <ul className="space-y-5 text-gray-400 font-light">
                <li><Link to="/builder" className="hover:text-kandura-gold transition-colors flex items-center gap-2"><div className="w-1.5 h-1.5 rounded-full bg-kandura-gold"></div> {t('landing.footer.exploreLink1')}</Link></li>
                <li><Link to="/explore" className="hover:text-kandura-gold transition-colors flex items-center gap-2"><div className="w-1.5 h-1.5 rounded-full bg-kandura-gold"></div> {t('landing.footer.exploreLink2')}</Link></li>
                <li><Link to="/login" state={{ from: location }} className="hover:text-kandura-gold transition-colors flex items-center gap-2"><div className="w-1.5 h-1.5 rounded-full bg-kandura-gold"></div> {t('landing.footer.exploreLink3')}</Link></li>
              </ul>
            </div>

            <div>
              <h4 className="text-lg font-bold mb-8 text-white uppercase tracking-widest">{t('landing.footer.contactTitle')}</h4>
              <ul className="space-y-5 text-gray-400 font-light">
                <li className="flex items-center gap-3"><Mail className="w-5 h-5 text-kandura-gold" /> VIP@kandura.ae</li>
                <li className="flex items-center gap-3"><ArrowUpRight className="w-5 h-5 text-kandura-gold" /> {t('landing.footer.location')}</li>
              </ul>
            </div>
          </div>

          <div className="flex flex-col md:flex-row justify-between items-center gap-6 text-sm text-gray-500 font-medium tracking-wide">
            <p>{t('landing.footer.copyright', { year: new Date().getFullYear() })}</p>
            <div className="flex gap-8">
              <a href="#" className="hover:text-kandura-gold transition-colors">{t('landing.footer.terms')}</a>
              <a href="#" className="hover:text-kandura-gold transition-colors">{t('landing.footer.privacy')}</a>
            </div>
          </div>
        </div>
      </footer>

      <style dangerouslySetInnerHTML={{__html: `
        @keyframes marquee { 0% { transform: translateX(0%); } 100% { transform: translateX(100%); } }
      `}} />
    </div>
  );
};
