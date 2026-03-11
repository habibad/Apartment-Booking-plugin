/**
 * Apartment Booking System - Frontend JavaScript
 */

(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        initializeBookingForm();
        initializeCompactBookingForm();
        initializeFilterForm();
        initializeModal();
        initializeGallery();
    });
    
    /**
     * Initialize compact booking form (for shortcode)
     */
    function initializeCompactBookingForm() {
        const $form = $('#abs-compact-booking-form');
        
        if ($form.length === 0) {
            return;
        }
        
        // Set minimum dates
        const today = new Date().toISOString().split('T')[0];
        $('#abs-compact-check-in').attr('min', today);
        
        // Update check-out minimum date when check-in changes
        $('#abs-compact-check-in').on('change', function() {
            const checkInDate = new Date($(this).val());
            checkInDate.setDate(checkInDate.getDate() + 1);
            const minCheckOut = checkInDate.toISOString().split('T')[0];
            $('#abs-compact-check-out').attr('min', minCheckOut);
            
            // Reset check-out if it's before the new minimum
            const currentCheckOut = $('#abs-compact-check-out').val();
            if (currentCheckOut && new Date(currentCheckOut) <= new Date($(this).val())) {
                $('#abs-compact-check-out').val('');
            }
        });
        
        // Handle form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            
            const $submitBtn = $(this).find('.abs-compact-button');
            const originalText = $submitBtn.text();
            
            // Get form data
            const checkIn = $('#abs-compact-check-in').val();
            const checkOut = $('#abs-compact-check-out').val();
            const guests = $('#abs-compact-guests').val();
            const apartmentId = $('input[name="apartment_id"]').val();
            
            // Validate dates
            if (!checkIn || !checkOut) {
                alert(absData.strings.select_dates);
                return;
            }
            
            if (!guests) {
                alert(absData.strings.select_guests);
                return;
            }
            
            if (new Date(checkOut) <= new Date(checkIn)) {
                alert(absData.strings.invalid_dates);
                return;
            }
            
            // Show loading state
            $form.addClass('abs-loading');
            $submitBtn.prop('disabled', true).text('Checking...');

            // If no apartment ID specified, try to find an available apartment that matches the criteria
            if (!apartmentId || parseInt(apartmentId, 10) === 0) {
                $.ajax({
                    url: absData.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'abs_find_available_apartment',
                        nonce: absData.nonce,
                        check_in: checkIn,
                        check_out: checkOut,
                        guests: guests
                    },
                    success: function(findResp) {
                        if (findResp.success && findResp.data.url) {
                            const params = new URLSearchParams({
                                check_in: checkIn,
                                check_out: checkOut,
                                guests: guests
                            });
                            window.location.href = findResp.data.url + '?' + params.toString();
                        } else {
                            alert(findResp.data && findResp.data.message ? findResp.data.message : absData.strings.not_available);
                            $form.removeClass('abs-loading');
                            $submitBtn.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function() {
                        alert(absData.strings.booking_error);
                        $form.removeClass('abs-loading');
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                });

                return;
            }

            // AJAX request to check availability for a specific apartment
            $.ajax({
                url: absData.ajax_url,
                type: 'POST',
                data: {
                    action: 'abs_check_availability',
                    nonce: absData.nonce,
                    apartment_id: apartmentId,
                    check_in: checkIn,
                    check_out: checkOut,
                    guests: guests
                },
                success: function(response) {
                    if (response.success) {
                        // Apartment is available - redirect to single page
                        let apartmentUrl = '';

                        if (apartmentId && apartmentId > 0) {
                            // Get apartment URL via AJAX
                            $.ajax({
                                url: absData.ajax_url,
                                type: 'POST',
                                data: {
                                    action: 'abs_get_apartment_url',
                                    nonce: absData.nonce,
                                    apartment_id: apartmentId
                                },
                                success: function(urlResponse) {
                                    if (urlResponse.success && urlResponse.data.url) {
                                        // Redirect with query parameters
                                        const params = new URLSearchParams({
                                            check_in: checkIn,
                                            check_out: checkOut,
                                            guests: guests
                                        });
                                        window.location.href = urlResponse.data.url + '?' + params.toString();
                                    } else {
                                        alert('Unable to redirect. Please try booking directly from the apartment page.');
                                        $form.removeClass('abs-loading');
                                        $submitBtn.prop('disabled', false).text(originalText);
                                    }
                                },
                                error: function() {
                                    alert(absData.strings.booking_error);
                                    $form.removeClass('abs-loading');
                                    $submitBtn.prop('disabled', false).text(originalText);
                                }
                            });
                        } else {
                            alert('Please specify an apartment ID for this booking form.');
                            $form.removeClass('abs-loading');
                            $submitBtn.prop('disabled', false).text(originalText);
                        }
                    } else {
                        // Not available - show alert
                        alert(response.data.message || absData.strings.not_available);
                        $form.removeClass('abs-loading');
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert(absData.strings.booking_error);
                    $form.removeClass('abs-loading');
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
    }
    
    /**
     * Initialize filter form
     */
    function initializeFilterForm() {
        const $form = $('#abs-filter-form');
        if ($form.length === 0) {
            return;
        }

        // Set minimum dates
        const today = new Date().toISOString().split('T')[0];
        $('#abs-filter-check-in').attr('min', today);

        // Update check-out minimum date when check-in changes
        $('#abs-filter-check-in').on('change', function() {
            const checkInDate = new Date($(this).val());
            checkInDate.setDate(checkInDate.getDate() + 1);
            const minCheckOut = checkInDate.toISOString().split('T')[0];
            $('#abs-filter-check-out').attr('min', minCheckOut);

            // Reset check-out if it's before the new minimum
            const currentCheckOut = $('#abs-filter-check-out').val();
            if (currentCheckOut && new Date(currentCheckOut) <= new Date($(this).val())) {
                $('#abs-filter-check-out').val('');
            }
        });

        $form.on('submit', function(e) {
            e.preventDefault();

            const $submitBtn = $(this).find('.abs-filter-button');
            const originalText = $submitBtn.text();

            // Get form data
            const checkIn = $('#abs-filter-check-in').val();
            const checkOut = $('#abs-filter-check-out').val();
            const guests = $('#abs-filter-guests').val();

            // Validate
            if (!checkIn || !checkOut) {
                alert(absData.strings.select_dates);
                return;
            }

            if (!guests) {
                alert(absData.strings.select_guests);
                return;
            }

            if (new Date(checkOut) <= new Date(checkIn)) {
                alert(absData.strings.invalid_dates);
                return;
            }

            // Show loading state
            $submitBtn.prop('disabled', true).text('Searching...');

            // Find an available apartment and redirect to it
            $.ajax({
                url: absData.ajax_url,
                type: 'POST',
                data: {
                    action: 'abs_find_available_apartment',
                    nonce: absData.nonce,
                    check_in: checkIn,
                    check_out: checkOut,
                    guests: guests
                },
                success: function(response) {
                    if (response.success && response.data.url) {
                        const params = new URLSearchParams({
                            check_in: checkIn,
                            check_out: checkOut,
                            guests: guests
                        });
                        window.location.href = response.data.url + '?' + params.toString();
                    } else {
                        alert(response.data && response.data.message ? response.data.message : absData.strings.not_available);
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert(absData.strings.booking_error);
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
    }

    /**
     * Initialize booking form
     */
    function initializeBookingForm() {
        const $form = $('#abs-availability-form');
        const $result = $('.abs-availability-result');
        
        // Set minimum dates
        const today = new Date().toISOString().split('T')[0];
        $('#abs-check-in').attr('min', today);
        
        // Update check-out minimum date when check-in changes
        $('#abs-check-in').on('change', function() {
            const checkInDate = new Date($(this).val());
            checkInDate.setDate(checkInDate.getDate() + 1);
            const minCheckOut = checkInDate.toISOString().split('T')[0];
            $('#abs-check-out').attr('min', minCheckOut);
            
            // Reset check-out if it's before the new minimum
            const currentCheckOut = $('#abs-check-out').val();
            if (currentCheckOut && new Date(currentCheckOut) <= new Date($(this).val())) {
                $('#abs-check-out').val('');
            }
        });
        
        // Handle form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            
            const $submitBtn = $(this).find('button[type="submit"]');
            const originalText = $submitBtn.text();
            
            // Validate dates
            const checkIn = $('#abs-check-in').val();
            const checkOut = $('#abs-check-out').val();
            
            if (!checkIn || !checkOut) {
                showResult('error', absData.strings.select_dates);
                return;
            }
            
            if (new Date(checkOut) <= new Date(checkIn)) {
                showResult('error', absData.strings.invalid_dates);
                return;
            }
            
            // Show loading state
            $submitBtn.prop('disabled', true).text('Checking...');
            $result.hide();
            
            // AJAX request
            $.ajax({
                url: absData.ajax_url,
                type: 'POST',
                data: {
                    action: 'abs_check_availability',
                    nonce: absData.nonce,
                    apartment_id: $('input[name="apartment_id"]').val(),
                    check_in: checkIn,
                    check_out: checkOut,
                    guests: $('#abs-guests').val()
                },
                success: function(response) {
                    if (response.success) {
                        showResult('success', response.data.message);
                        
                        // Show booking modal
                        setTimeout(function() {
                            openBookingModal({
                                checkIn: checkIn,
                                checkOut: checkOut,
                                guests: $('#abs-guests').val(),
                                days: response.data.days
                            });
                        }, 1000);
                    } else {
                        showResult('error', response.data.message);
                    }
                },
                error: function() {
                    showResult('error', absData.strings.booking_error);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
        
        function showResult(type, message) {
            $result.removeClass('success error').addClass(type).html(message).slideDown();
        }
    }
    
    /**
     * Initialize modal
     */
    function initializeModal() {
        const $modal = $('#abs-booking-modal');
        const $form = $('#abs-booking-form');
        
        // Close modal on X click
        $('.abs-modal-close').on('click', function() {
            closeModal();
        });
        
        // Close modal on outside click
        $modal.on('click', function(e) {
            if ($(e.target).is($modal)) {
                closeModal();
            }
        });
        
        // Handle booking form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            
            const $submitBtn = $(this).find('button[type="submit"]');
            const originalText = $submitBtn.text();
            
            // Validate form
            const name = $('#customer-name').val().trim();
            const email = $('#customer-email').val().trim();
            const phone = $('#customer-phone').val().trim();
            
            if (!name || !email || !phone) {
                alert(absData.strings.fill_details);
                return;
            }
            
            // Show loading state
            $submitBtn.prop('disabled', true).text('Submitting...');
            
            // Get form data
            const formData = {
                action: 'abs_submit_booking',
                nonce: absData.nonce,
                apartment_id: $('input[name="apartment_id"]').val(),
                check_in: $('#modal-check-in').val(),
                check_out: $('#modal-check-out').val(),
                guests: $('#modal-guests').val(),
                customer_name: name,
                customer_email: email,
                customer_phone: phone,
                customer_message: $('#customer-message').val()
            };
            
            // AJAX request
            $.ajax({
                url: absData.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        closeModal();
                        $form[0].reset();
                        $('#abs-availability-form')[0].reset();
                        $('.abs-availability-result').hide();
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert(absData.strings.booking_error);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
    }
    
    /**
     * Open booking modal
     */
    function openBookingModal(data) {
        const $modal = $('#abs-booking-modal');
        
        // Format dates for display
        const checkInDate = new Date(data.checkIn);
        const checkOutDate = new Date(data.checkOut);
        
        const checkInFormatted = formatDate(checkInDate) + ' at ' + absData.check_in_time;
        const checkOutFormatted = formatDate(checkOutDate) + ' at ' + absData.check_out_time;
        
        // Populate modal
        $('#modal-check-in').val(data.checkIn);
        $('#modal-check-out').val(data.checkOut);
        $('#modal-guests').val(data.guests);
        
        $('#summary-check-in').text(checkInFormatted);
        $('#summary-check-out').text(checkOutFormatted);
        $('#summary-guests').text(data.guests);
        $('#summary-days').text(data.days);
        
        // Show modal
        $modal.addClass('active').fadeIn();
        $('body').css('overflow', 'hidden');
    }
    
    /**
     * Close booking modal
     */
    function closeModal() {
        const $modal = $('#abs-booking-modal');
        $modal.removeClass('active').fadeOut();
        $('body').css('overflow', 'auto');
    }
    
    /**
     * Format date for display
     */
    function formatDate(date) {
        const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                       'July', 'August', 'September', 'October', 'November', 'December'];
        return months[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
    }
    
    /**
     * Initialize gallery
     */
    function initializeGallery() {
        // Click on thumbnail to change main image
        $('.abs-gallery-thumb').on('click', function() {
            const newSrc = $(this).attr('src').replace('medium', 'large');
            $('.abs-gallery-main img').attr('src', newSrc);
            
            // Add active class
            $('.abs-gallery-thumb').removeClass('active');
            $(this).addClass('active');
        });
        
        // Set first thumbnail as active
        $('.abs-gallery-thumb').first().addClass('active');
    }
    
})(jQuery);


/**
 * Availability Calendar JavaScript
 * Add this to assets/js/frontend.js or create a separate file
 */

(function($) {
    'use strict';
    
    // Add to the existing document ready function
    $(document).ready(function() {
        initializeAvailabilityCalendar();
    });
    
    /**
     * Initialize availability calendar
     */
    function initializeAvailabilityCalendar() {
        const $container = $('#abs-calendar-container');
        
        if ($container.length === 0) {
            return;
        }
        
        const apartmentId = $container.data('apartment-id');
        let currentStartMonth = 0; // Offset from current month
        
        // Initial load
        loadCalendar(apartmentId, currentStartMonth);
        
        // Navigation buttons
        $('#abs-calendar-prev').on('click', function() {
            if (currentStartMonth > 0) {
                currentStartMonth -= 4;
                if (currentStartMonth < 0) currentStartMonth = 0;
                loadCalendar(apartmentId, currentStartMonth);
            }
        });
        
        $('#abs-calendar-next').on('click', function() {
            currentStartMonth += 4;
            loadCalendar(apartmentId, currentStartMonth);
        });
        
        /**
         * Load calendar for 4 months
         */
        function loadCalendar(apartmentId, startMonthOffset) {
            $container.addClass('abs-loading');
            
            // Get booked dates from server
            $.ajax({
                url: absData.ajax_url,
                type: 'POST',
                data: {
                    action: 'abs_get_calendar_data',
                    nonce: absData.nonce,
                    apartment_id: apartmentId
                },
                success: function(response) {
                    if (response.success) {
                        renderCalendar(response.data.booked_dates, startMonthOffset);
                    }
                },
                error: function() {
                    console.error('Failed to load calendar data');
                },
                complete: function() {
                    $container.removeClass('abs-loading');
                }
            });
        }
        
        /**
         * Render 4-month calendar view
         */
        function renderCalendar(bookedDates, startMonthOffset) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            const todayStr = formatDateForComparison(today);
            
            $container.empty();
            
            // Render 4 months starting from startMonthOffset
            for (let i = 0; i < 4; i++) {
                const monthOffset = startMonthOffset + i;
                const monthDate = new Date(today.getFullYear(), today.getMonth() + monthOffset, 1);
                
                const monthHtml = renderMonth(monthDate, bookedDates, todayStr);
                $container.append(monthHtml);
            }
            
            // Update navigation buttons
            $('#abs-calendar-prev').prop('disabled', startMonthOffset === 0);
        }
        
        /**
         * Render a single month
         */
        function renderMonth(monthDate, bookedDates, todayStr) {
            const monthNames = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            
            const year = monthDate.getFullYear();
            const month = monthDate.getMonth();
            const monthName = monthNames[month];
            
            // Get first day of month and number of days
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const daysInMonth = lastDay.getDate();
            const startingDayOfWeek = firstDay.getDay();
            
            let html = '<div class="abs-calendar-month">';
            html += '<div class="abs-month-header">' + monthName + ' ' + year + '</div>';
            html += '<div class="abs-calendar-grid">';
            
            // Weekday headers
            html += '<div class="abs-weekday-row">';
            weekdays.forEach(day => {
                html += '<div class="abs-weekday">' + day + '</div>';
            });
            html += '</div>';
            
            // Dates grid
            html += '<div class="abs-dates-grid">';
            
            // Empty cells before first day
            for (let i = 0; i < startingDayOfWeek; i++) {
                html += '<div class="abs-calendar-day abs-empty"></div>';
            }
            
            // Days of the month
            for (let day = 1; day <= daysInMonth; day++) {
                const currentDate = new Date(year, month, day);
                const dateStr = formatDateForComparison(currentDate);
                
                let dayClass = 'abs-calendar-day';
                
                // Determine day status
                if (dateStr === todayStr) {
                    dayClass += ' abs-today';
                } else if (currentDate < new Date(todayStr)) {
                    dayClass += ' abs-past';
                } else if (bookedDates.includes(dateStr)) {
                    dayClass += ' abs-booked';
                } else {
                    dayClass += ' abs-available';
                }
                
                html += '<div class="' + dayClass + '" data-date="' + dateStr + '">';
                html += day;
                html += '</div>';
            }
            
            html += '</div>'; // dates-grid
            html += '</div>'; // calendar-grid
            html += '</div>'; // calendar-month
            
            return html;
        }
        
        /**
         * Format date as YYYY-MM-DD for comparison
         */
        function formatDateForComparison(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return year + '-' + month + '-' + day;
        }
    }
    
})(jQuery);