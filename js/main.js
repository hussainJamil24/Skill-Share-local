//Using jQuery for client-side functionality

$(document).ready(function() {
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Confirm delete actions
    $('.btn-delete').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });
    
    // Confirm suspend actions
    $('.btn-suspend').on('click', function(e) {
        if (!confirm('Are you sure you want to suspend this user?')) {
            e.preventDefault();
        }
    });
    
    // Form validation indicator
    $('input, textarea, select').on('blur', function() {
        if ($(this).val() !== '' && $(this).is(':valid')) {
            $(this).addClass('is-valid').removeClass('is-invalid');
        }
    });
    
    // Character counter for textareas
    $('textarea[maxlength]').each(function() {
        const maxLength = $(this).attr('maxlength');
        $(this).after('<small class="text-muted char-counter">0 / ' + maxLength + ' characters</small>');
        
        $(this).on('input', function() {
            const currentLength = $(this).val().length;
            $(this).next('.char-counter').text(currentLength + ' / ' + maxLength + ' characters');
        });
    });
    
    // Preview image before upload
    $('#photo').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#image-preview').html('<img src="' + e.target.result + '" class="img-fluid rounded mt-2" style="max-height: 200px;">');
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Filter sessions (for browse page)
    $('#filter-form input, #filter-form select').on('change', function() {
        $('#filter-form').submit();
    });
    
    // Rating stars interaction
    $('.rating-input').on('click', '.star', function() {
        const rating = $(this).data('rating');
        $('#rating-value').val(rating);
        
        $(this).parent().find('.star').each(function(index) {
            if (index < rating) {
                $(this).removeClass('bi-star').addClass('bi-star-fill');
            } else {
                $(this).removeClass('bi-star-fill').addClass('bi-star');
            }
        });
    });
    
    // Smooth scroll to anchor
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        const target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 70
            }, 500);
        }
    });
    
    // Toggle password visibility
    $('.toggle-password').on('click', function() {
        const input = $($(this).data('target'));
        const icon = $(this).find('i');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
});

/**
 * Show loading spinner
 */
function showLoading() {
    $('body').append('<div class="spinner-overlay"><div class="spinner-border text-light" role="status"></div></div>');
}

/**
 * Hide loading spinner
 */
function hideLoading() {
    $('.spinner-overlay').remove();
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return '€' + parseFloat(amount).toFixed(2);
}

/**
 * Calculate CO2 savings
 */
function calculateCO2Savings(participants, co2PerParticipant) {
    return participants * co2PerParticipant;
}