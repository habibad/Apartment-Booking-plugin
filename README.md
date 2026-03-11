# Apartment Booking System - WordPress Plugin

A comprehensive WordPress plugin for managing apartment rentals with booking calendar, availability checking, and email notifications.

## Features

- ✅ Custom Post Type for Apartments
- ✅ Advanced Booking Management System
- ✅ Real-time Availability Checking
- ✅ Interactive Booking Calendar
- ✅ Email Notifications (Customer & Admin)
- ✅ Booking Status Management (Pending, Confirmed, Cancelled, Completed)
- ✅ Apartment Gallery Management
- ✅ Features & Amenities Management
- ✅ Fixed Check-in/Check-out Times
- ✅ Responsive Design
- ✅ AJAX-powered Forms
- ✅ Admin Dashboard for Booking Management

## Installation

### Method 1: Manual Installation

1. Download the plugin folder
2. Upload the `apartment-booking-system` folder to `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Configure settings in **Bookings > Settings**

### Method 2: ZIP Installation

1. Create a ZIP file of the entire plugin folder
2. Go to WordPress Admin > Plugins > Add New
3. Click "Upload Plugin" button
4. Choose the ZIP file and click "Install Now"
5. Activate the plugin

## File Structure

```
apartment-booking-system/
├── apartment-booking-system.php    (Main plugin file)
├── includes/
│   ├── class-abs-post-type.php    (Custom post type registration)
│   ├── class-abs-booking.php      (Booking management)
│   ├── class-abs-email.php        (Email notifications)
│   ├── class-abs-admin.php        (Admin interface)
│   ├── class-abs-frontend.php     (Frontend display)
│   └── class-abs-ajax.php         (AJAX handlers)
├── templates/
│   └── single-apartment.php       (Apartment single page template)
├── assets/
│   ├── css/
│   │   ├── frontend.css           (Frontend styles)
│   │   └── admin.css              (Admin styles)
│   └── js/
│       ├── frontend.js            (Frontend JavaScript)
│       └── admin.js               (Admin JavaScript)
└── README.md                      (This file)
```

## Usage

### Creating an Apartment

1. Go to **Apartments > Add New** in WordPress admin
2. Enter apartment title and description
3. Set featured image (main apartment image)
4. Fill in apartment details:
   - Number of bedrooms
   - Number of bathrooms
   - Maximum guests (sleeps)
   - Price per night
   - Address, city, state, country
5. Select features and amenities
6. Add gallery images
7. Publish the apartment

### Managing Bookings

1. Go to **Bookings > All Bookings**
2. View all bookings with status filters
3. Click "View" to see booking details
4. Actions available:
   - Confirm booking (sends confirmation email)
   - Cancel booking (sends cancellation email)
   - Mark as completed
   - Delete booking

### Booking Flow (Customer Side)

1. Customer visits apartment page
2. Selects check-in and check-out dates
3. Selects number of guests
4. Clicks "Check Availability"
5. If available, a popup appears for personal details
6. Customer fills in:
   - Full name
   - Email address
   - Phone number
   - Special requests (optional)
7. Submits booking request
8. Receives confirmation email
9. Admin receives notification email

### Email Notifications

The plugin sends automatic emails for:

1. **Booking Request Received** (to customer)
   - Sent when booking is submitted
   - Contains all booking details
   - Status: Pending

2. **New Booking Notification** (to admin)
   - Sent when booking is submitted
   - Contains customer and booking details
   - Link to admin dashboard

3. **Booking Confirmed** (to customer)
   - Sent when admin confirms the booking
   - Contains confirmed booking details

4. **Booking Cancelled** (to customer)
   - Sent when admin cancels the booking
   - Contains cancellation notice

### Settings Configuration

Go to **Bookings > Settings** to configure:

1. **Check-in Time**: Default is 2:30 PM
2. **Check-out Time**: Default is 11:00 AM
3. **Admin Email**: Email to receive booking notifications
4. **From Name**: Name shown in outgoing emails
5. **From Email**: Email address for outgoing emails

## Database Tables

The plugin creates one custom table:

### wp_abs_bookings

Stores all booking information:
- id (Primary Key)
- apartment_id
- customer_name
- customer_email
- customer_phone
- customer_message
- check_in_date
- check_out_date
- total_days
- guests
- status (pending, confirmed, cancelled, completed)
- booking_date
- updated_date

## Shortcodes

### [apartment_booking]

Display booking form on any page/post:

```php
[apartment_booking apartment_id="123"]
```

If apartment_id is not provided, it uses the current post ID.

## Template Customization

To customize the apartment single page template:

1. Copy `templates/single-apartment.php` to your theme folder
2. Create path: `your-theme/apartment-booking-system/single-apartment.php`
3. Modify the template as needed
4. The plugin will automatically use your custom template

## Hooks for Developers

### Actions

```php
// After booking is created
do_action('abs_booking_created', $booking_id);

// After booking status is updated
do_action('abs_booking_status_updated', $booking_id, $old_status, $new_status);

// Before sending emails
do_action('abs_before_send_email', $email_type, $booking_id);
```

### Filters

```php
// Modify email content
apply_filters('abs_email_content', $content, $booking_id, $email_type);

// Modify email headers
apply_filters('abs_email_headers', $headers);

// Modify booking form fields
apply_filters('abs_booking_form_fields', $fields);

// Modify available features list
apply_filters('abs_available_features', $features);
```

## AJAX Endpoints

The plugin uses the following AJAX actions:

1. `abs_check_availability` - Check if dates are available
2. `abs_submit_booking` - Submit booking request
3. `abs_get_booked_dates` - Get booked dates for calendar

## Security Features

- ✅ Nonce verification on all forms
- ✅ Data sanitization and validation
- ✅ SQL injection prevention (prepared statements)
- ✅ XSS protection (escaped output)
- ✅ CSRF protection
- ✅ Capability checks for admin actions

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- jQuery (included with WordPress)

## Frequently Asked Questions

### How do I change check-in/check-out times?

Go to **Bookings > Settings** and update the times there.

### Can customers book the same day?

No, the plugin prevents booking dates in the past. Check-in date must be today or later.

### What happens when a booking is pending?

The apartment is blocked for those dates until the admin confirms or cancels the booking.

### Can I have multiple apartments?

Yes! You can create unlimited apartments, each with its own booking calendar.

### How do I customize email templates?

Currently, you can modify the email template by editing the `class-abs-email.php` file, specifically the `get_template()` method.

### Does this integrate with payment gateways?

No, this version doesn't include payment processing. It's designed for booking requests that are confirmed manually by the admin.

## Support

For support, bug reports, or feature requests:
1. Check the documentation
2. Review existing support threads
3. Submit a new support ticket

## Changelog

### Version 1.0.0
- Initial release
- Custom post type for apartments
- Booking management system
- Email notifications
- Admin dashboard
- Frontend booking form
- Gallery management
- Features management

## Credits

Developed by: Your Name
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

## Upgrade Notice

### 1.0.0
Initial release of the Apartment Booking System plugin.
