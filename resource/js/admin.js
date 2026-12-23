/**
 * Admin Panel JS
 */

$(function() {
    // Toggle sidebar on mobile
    $('#toggle-sidebar').on('click', function() {
        $('#sidebar').toggleClass('show');
    });

    // Close sidebar when clicking outside on mobile
    $(document).on('click', function(e) {
        if ($(window).width() < 768) {
            if (!$(e.target).closest('#sidebar, #toggle-sidebar').length) {
                $('#sidebar').removeClass('show');
            }
        }
    });
});
