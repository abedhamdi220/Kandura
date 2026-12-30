/**
 * Customer List Page Script
 * المسار: resources/js/pages/customer-list.js
 *
 * يحتوي على المنطق المشترك بين جميع صفحات عرض العملاء والإداريين (AOS, Fade-in, Pagination, SweetAlert).
 *
 * ملاحظات الاعتمادية:
 * - يستخدم المكتبات العامة من layouts/app عند توفرها، مع تأكيد حذف احتياطي دون SweetAlert.
 * - تمرر قوالب Blade رسائل الجلسة والترجمات عبر window.laravelData.
 */

document.addEventListener('DOMContentLoaded', function () {
    
    // 1. تهيئة AOS (Animation On Scroll)
    // نتحقق من وجود المكتبة قبل البدء
    if (window.AOS) {
        window.AOS.init({
            duration: 600,
            easing: 'ease-out-cubic',
            once: true,
            // نستخدم 80 كـ offset كقيمة افتراضية لضمان عمل جيد في معظم الصفحات
            offset: 80 
        });
    }

    // 2. تأثير الظهور التدريجي (Fade In)
    document.querySelectorAll('.fade-in').forEach((el, idx) => {
        // نستخدم setTimeout لإضافة تأخير بسيط بين ظهور العناصر
        setTimeout(() => el.classList.add('show'), 80 * (idx + 1));
    });

    // 3. Session feedback (SweetAlert when available, native alert as a fallback).
    if (window.laravelData) {
        if (window.Swal) {
            const Toast = window.Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });

            if (window.laravelData.success) {
                Toast.fire({ icon: 'success', title: window.laravelData.success });
            }

            if (window.laravelData.error) {
                Toast.fire({ icon: 'error', title: window.laravelData.error });
            }
        } else {
            if (window.laravelData.success) window.alert(window.laravelData.success);
            if (window.laravelData.error) window.alert(window.laravelData.error);
        }
    }

    // 4. التعامل مع تغيير عدد العناصر في الصفحة (Pagination)
    const perPageSelect = document.getElementById('perPageSelect');
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            const form = document.getElementById('filterForm');
            // التأكد من وجود الفورم قبل التعامل معه
            if (form) {
                const urlParams = new URLSearchParams(new FormData(form));
                urlParams.set('page', 1);
                urlParams.set('perPage', this.value);
                window.location.search = urlParams.toString();
            }
        });
    }

    // 5. Shared delete confirmation for admin/customer lists.
    const deleteMessages = window.laravelData?.messages || {};
    document.querySelectorAll('.delete-admin, .delete-item').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (window.Swal) {
                e.preventDefault();
                window.Swal.fire({
                    title: deleteMessages.confirmTitle || 'Are you sure?',
                    text: deleteMessages.confirmText || 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#9f3434',
                    cancelButtonColor: '#83756c',
                    confirmButtonText: deleteMessages.confirmButton || 'Yes, delete it!',
                    cancelButtonText: deleteMessages.cancelButton || 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                });
                return;
            }

            // Keep delete protection when an extension blocks the SweetAlert CDN.
            if (!window.confirm(deleteMessages.confirmText || 'Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // 6. تهيئة Dropdown Bootstrap (مهم لصفحة الإداريين)
    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        // يتم استهداف الدروب داون داخل نطاق محدد إذا لزم الأمر
        document.querySelectorAll('.dropdown-toggle').forEach(dropdownToggleEl => {
             // نستخدم try/catch للتعامل مع أي مشكلة في تهيئة الدروب داون غير المهيأ
            try { new bootstrap.Dropdown(dropdownToggleEl); } catch (e) { /* ignore */ }
        });
    }
});