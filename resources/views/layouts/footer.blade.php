<div class="footer-wrapper kandura-admin-footer">
    <div class="footer-section f-section-1">
        <p>© {{ now()->year }} Kandura Atelier. {{ app()->getLocale() === 'ar' ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}</p>
    </div>
    <div class="footer-section f-section-2">
        <p>{{ app()->getLocale() === 'ar' ? 'مساحة إدارة المتجر' : 'Store administration workspace' }}</p>
    </div>
</div>
