/**
 * Mailbox / Notifications Logic
 * Handles AJAX requests for reading/deleting notifications
 */

document.addEventListener('DOMContentLoaded', function() {
    // إعداد CSRF Token لطلبات Ajax
    if ($) {
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') }
        });

        // Single Read Logic
        $('.btn-mark-read').on('click', function(e) {
            e.preventDefault();
            let btn = $(this);
            let id = btn.data('id');
            btn.prop('disabled', true);

            // تأكد من المسار الصحيح في Blade أو مرره كمتغير
            const url = window.mailboxRoutes ? window.mailboxRoutes.read : '/admin/notifications/read';

            $.ajax({
                url: url,
                method: 'POST',
                data: { id: id },
                success: function(response) {
                    if(response.success) {
                        Snackbar.show({ text: (window.mailboxMessages && window.mailboxMessages.markedRead) || 'Marked as read', pos: 'bottom-right', actionTextColor: '#2a1a17', backgroundColor: '#d4af37' });
                        $('#mail-item-' + id).removeClass('mailInbox');
                        btn.remove();
                    }
                },
                error: function() { btn.prop('disabled', false); }
            });
        });

        // Mark All Read Logic
        $('#mark-all-read-btn').on('click', function(e) {
            e.preventDefault();
            let btn = $(this);
            btn.prop('disabled', true);

            const url = window.mailboxRoutes ? window.mailboxRoutes.readAll : '/admin/notifications/read-all';

            $.ajax({
                url: url,
                method: 'POST',
                success: function(response) {
                    Snackbar.show({ text: (window.mailboxMessages && window.mailboxMessages.allMarkedRead) || 'All notifications marked as read', pos: 'bottom-right', actionTextColor: '#2a1a17', backgroundColor: '#d4af37' });
                    $('.mail-item').removeClass('mailInbox');
                    $('.btn-mark-read').remove();
                    $('.mail-badge').text('0');
                },
                error: function() { btn.prop('disabled', false); }
            });
        });

        // Delete Logic
        $('.btn-delete-notification').on('click', function(e) {
            e.preventDefault();
            let btn = $(this);
            let id = btn.data('id');

            const url = window.mailboxRoutes ? window.mailboxRoutes.delete : '/admin/notifications/delete';

            Swal.fire({
                title: (window.mailboxMessages && window.mailboxMessages.deleteConfirmTitle) || 'Are you sure?',
                text: (window.mailboxMessages && window.mailboxMessages.deleteConfirmText) || "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: (window.mailboxMessages && window.mailboxMessages.deleteConfirmButton) || 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        method: 'POST',
                        data: { id: id },
                        success: function(response) {
                            if(response.success) {
                                $('#mail-item-' + id).slideUp(300, function() { $(this).remove(); });
                                if(document.querySelector('.close-message')) {
                                    document.querySelector('.close-message').click();
                                }
                                Swal.fire(
                                    (window.mailboxMessages && window.mailboxMessages.deletedTitle) || 'Deleted!',
                                    (window.mailboxMessages && window.mailboxMessages.deletedMessage) || 'Notification has been deleted.',
                                    'success'
                                );
                            }
                        }
                    });
                }
            });
        });
    }
});
