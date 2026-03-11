<?php
/**
 * Custom Post Type for Apartments
 */

if (!defined('ABSPATH')) {
    exit;
}

class ABS_Post_Type {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomies'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'), 10, 2);
    }
    
    /**
     * Register Apartment post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => __('Apartments', 'apartment-booking'),
            'singular_name'         => __('Apartment', 'apartment-booking'),
            'menu_name'             => __('Apartments', 'apartment-booking'),
            'add_new'               => __('Add New', 'apartment-booking'),
            'add_new_item'          => __('Add New Apartment', 'apartment-booking'),
            'edit_item'             => __('Edit Apartment', 'apartment-booking'),
            'new_item'              => __('New Apartment', 'apartment-booking'),
            'view_item'             => __('View Apartment', 'apartment-booking'),
            'search_items'          => __('Search Apartments', 'apartment-booking'),
            'not_found'             => __('No apartments found', 'apartment-booking'),
            'not_found_in_trash'    => __('No apartments found in trash', 'apartment-booking'),
        );
        
        $args = array(
            'labels'                => $labels,
            'public'                => true,
            'publicly_queryable'    => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'query_var'             => true,
            'rewrite'               => array('slug' => 'apartment'),
            'capability_type'       => 'post',
            'has_archive'           => true,
            'hierarchical'          => false,
            'menu_position'         => 5,
            'menu_icon'             => 'dashicons-building',
            'supports'              => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'          => true,
        );
        
        register_post_type('abs_apartment', $args);
    }
    
    /**
     * Register taxonomies
     */
    public function register_taxonomies() {
        // Location taxonomy
        $labels = array(
            'name'              => __('Locations', 'apartment-booking'),
            'singular_name'     => __('Location', 'apartment-booking'),
            'search_items'      => __('Search Locations', 'apartment-booking'),
            'all_items'         => __('All Locations', 'apartment-booking'),
            'parent_item'       => __('Parent Location', 'apartment-booking'),
            'parent_item_colon' => __('Parent Location:', 'apartment-booking'),
            'edit_item'         => __('Edit Location', 'apartment-booking'),
            'update_item'       => __('Update Location', 'apartment-booking'),
            'add_new_item'      => __('Add New Location', 'apartment-booking'),
            'new_item_name'     => __('New Location Name', 'apartment-booking'),
            'menu_name'         => __('Locations', 'apartment-booking'),
        );
        
        register_taxonomy('abs_location', 'abs_apartment', array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'location'),
            'show_in_rest'      => true,
        ));
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'abs_apartment_details',
            __('Apartment Details', 'apartment-booking'),
            array($this, 'render_details_meta_box'),
            'abs_apartment',
            'normal',
            'high'
        );
        
        add_meta_box(
            'abs_apartment_features',
            __('Features & Amenities', 'apartment-booking'),
            array($this, 'render_features_meta_box'),
            'abs_apartment',
            'normal',
            'high'
        );
        
        add_meta_box(
            'abs_apartment_gallery',
            __('Apartment Gallery', 'apartment-booking'),
            array($this, 'render_gallery_meta_box'),
            'abs_apartment',
            'normal',
            'high'
        );
    }
    
    /**
     * Render apartment details meta box
     */
    public function render_details_meta_box($post) {
        wp_nonce_field('abs_apartment_details_nonce', 'abs_apartment_details_nonce_field');
        
        $bedrooms = get_post_meta($post->ID, '_abs_bedrooms', true);
        $bathrooms = get_post_meta($post->ID, '_abs_bathrooms', true);
        $sleeps = get_post_meta($post->ID, '_abs_sleeps', true);
        $address = get_post_meta($post->ID, '_abs_address', true);
        $city = get_post_meta($post->ID, '_abs_city', true);
        $state = get_post_meta($post->ID, '_abs_state', true);
        $country = get_post_meta($post->ID, '_abs_country', true);
        $price_per_night = get_post_meta($post->ID, '_abs_price_per_night', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th><label for="abs_bedrooms"><?php _e('Bedrooms', 'apartment-booking'); ?></label></th>
                <td><input type="number" id="abs_bedrooms" name="abs_bedrooms" value="<?php echo esc_attr($bedrooms); ?>" min="0" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_bathrooms"><?php _e('Bathrooms', 'apartment-booking'); ?></label></th>
                <td><input type="number" id="abs_bathrooms" name="abs_bathrooms" value="<?php echo esc_attr($bathrooms); ?>" min="0" step="0.5" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_sleeps"><?php _e('Sleeps (Guests)', 'apartment-booking'); ?></label></th>
                <td><input type="number" id="abs_sleeps" name="abs_sleeps" value="<?php echo esc_attr($sleeps); ?>" min="1" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_price_per_night"><?php _e('Price Per Night', 'apartment-booking'); ?></label></th>
                <td><input type="number" id="abs_price_per_night" name="abs_price_per_night" value="<?php echo esc_attr($price_per_night); ?>" min="0" step="0.01" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_address"><?php _e('Address', 'apartment-booking'); ?></label></th>
                <td><input type="text" id="abs_address" name="abs_address" value="<?php echo esc_attr($address); ?>" class="large-text"></td>
            </tr>
            <tr>
                <th><label for="abs_city"><?php _e('City', 'apartment-booking'); ?></label></th>
                <td><input type="text" id="abs_city" name="abs_city" value="<?php echo esc_attr($city); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_state"><?php _e('State/Region', 'apartment-booking'); ?></label></th>
                <td><input type="text" id="abs_state" name="abs_state" value="<?php echo esc_attr($state); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="abs_country"><?php _e('Country', 'apartment-booking'); ?></label></th>
                <td><input type="text" id="abs_country" name="abs_country" value="<?php echo esc_attr($country); ?>" class="regular-text"></td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Render features meta box
     */
    public function render_features_meta_box($post) {
        wp_nonce_field('abs_apartment_features_nonce', 'abs_apartment_features_nonce_field');
        
        $features = get_post_meta($post->ID, '_abs_features', true);
        if (!is_array($features)) {
            $features = array();
        }
        
        $available_features = array(
            'wifi' => __('Free WiFi', 'apartment-booking'),
            'parking' => __('Free Parking', 'apartment-booking'),
            'kitchen' => __('Kitchen', 'apartment-booking'),
            'breakfast' => __('Breakfast', 'apartment-booking'),
            'heating' => __('Heating', 'apartment-booking'),
            'air_conditioning' => __('Air Conditioning', 'apartment-booking'),
            'hair_dryer' => __('Hair Dryer', 'apartment-booking'),
            'washer' => __('Washer', 'apartment-booking'),
            'dryer' => __('Dryer', 'apartment-booking'),
            'tv' => __('Television', 'apartment-booking'),
            'iron' => __('Iron & Ironing Board', 'apartment-booking'),
            'shampoo' => __('Shampoo', 'apartment-booking'),
            'hangers' => __('Hangers', 'apartment-booking'),
            'workspace' => __('Dedicated Workspace', 'apartment-booking'),
            'bathtub' => __('Bathtub', 'apartment-booking'),
            'paid_parking' => __('Paid Parking on Premises', 'apartment-booking'),
        );
        
        ?>
        <div class="abs-features-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
            <?php foreach ($available_features as $key => $label) : ?>
                <label style="display: flex; align-items: center; gap: 5px;">
                    <input type="checkbox" name="abs_features[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $features)); ?>>
                    <?php echo esc_html($label); ?>
                </label>
            <?php endforeach; ?>
        </div>
        <?php
    }
    
    /**
     * Render gallery meta box
     */
    public function render_gallery_meta_box($post) {
        wp_nonce_field('abs_apartment_gallery_nonce', 'abs_apartment_gallery_nonce_field');
        
        $gallery = get_post_meta($post->ID, '_abs_gallery', true);
        
        ?>
        <div class="abs-gallery-container">
            <input type="hidden" id="abs_gallery" name="abs_gallery" value="<?php echo esc_attr($gallery); ?>">
            <button type="button" class="button abs-upload-gallery"><?php _e('Add Images', 'apartment-booking'); ?></button>
            <button type="button" class="button abs-clear-gallery"><?php _e('Clear Gallery', 'apartment-booking'); ?></button>
            <div class="abs-gallery-preview" style="margin-top: 20px; display: flex; flex-wrap: wrap; gap: 10px;">
                <?php
                if ($gallery) {
                    $image_ids = explode(',', $gallery);
                    foreach ($image_ids as $image_id) {
                        $image_url = wp_get_attachment_image_url($image_id, 'thumbnail');
                        if ($image_url) {
                            echo '<div class="abs-gallery-image" style="position: relative;">';
                            echo '<img src="' . esc_url($image_url) . '" style="width: 100px; height: 100px; object-fit: cover;">';
                            echo '<button type="button" class="abs-remove-image" data-image-id="' . esc_attr($image_id) . '" style="position: absolute; top: 0; right: 0; background: red; color: white; border: none; cursor: pointer; padding: 2px 6px;">×</button>';
                            echo '</div>';
                        }
                    }
                }
                ?>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var mediaUploader;
            
            $('.abs-upload-gallery').on('click', function(e) {
                e.preventDefault();
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: '<?php _e('Choose Images', 'apartment-booking'); ?>',
                    button: {
                        text: '<?php _e('Add to Gallery', 'apartment-booking'); ?>'
                    },
                    multiple: true
                });
                
                mediaUploader.on('select', function() {
                    var attachments = mediaUploader.state().get('selection').toJSON();
                    var currentGallery = $('#abs_gallery').val();
                    var galleryIds = currentGallery ? currentGallery.split(',') : [];
                    
                    attachments.forEach(function(attachment) {
                        if (!galleryIds.includes(attachment.id.toString())) {
                            galleryIds.push(attachment.id);
                            $('.abs-gallery-preview').append(
                                '<div class="abs-gallery-image" style="position: relative;">' +
                                '<img src="' + attachment.sizes.thumbnail.url + '" style="width: 100px; height: 100px; object-fit: cover;">' +
                                '<button type="button" class="abs-remove-image" data-image-id="' + attachment.id + '" style="position: absolute; top: 0; right: 0; background: red; color: white; border: none; cursor: pointer; padding: 2px 6px;">×</button>' +
                                '</div>'
                            );
                        }
                    });
                    
                    $('#abs_gallery').val(galleryIds.join(','));
                });
                
                mediaUploader.open();
            });
            
            $('.abs-clear-gallery').on('click', function(e) {
                e.preventDefault();
                $('#abs_gallery').val('');
                $('.abs-gallery-preview').html('');
            });
            
            $(document).on('click', '.abs-remove-image', function() {
                var imageId = $(this).data('image-id');
                var currentGallery = $('#abs_gallery').val();
                var galleryIds = currentGallery.split(',').filter(id => id != imageId);
                
                $('#abs_gallery').val(galleryIds.join(','));
                $(this).closest('.abs-gallery-image').remove();
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save meta boxes
     */
    public function save_meta_boxes($post_id, $post) {
        // Check if it's an apartment post type
        if ($post->post_type !== 'abs_apartment') {
            return;
        }
        
        // Check nonces
        if (!isset($_POST['abs_apartment_details_nonce_field']) || 
            !wp_verify_nonce($_POST['abs_apartment_details_nonce_field'], 'abs_apartment_details_nonce')) {
            return;
        }
        
        // Check user permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save apartment details
        $fields = array('bedrooms', 'bathrooms', 'sleeps', 'address', 'city', 'state', 'country', 'price_per_night');
        foreach ($fields as $field) {
            if (isset($_POST['abs_' . $field])) {
                update_post_meta($post_id, '_abs_' . $field, sanitize_text_field($_POST['abs_' . $field]));
            }
        }
        
        // Save features
        if (isset($_POST['abs_features']) && is_array($_POST['abs_features'])) {
            update_post_meta($post_id, '_abs_features', array_map('sanitize_text_field', $_POST['abs_features']));
        } else {
            update_post_meta($post_id, '_abs_features', array());
        }
        
        // Save gallery
        if (isset($_POST['abs_gallery'])) {
            update_post_meta($post_id, '_abs_gallery', sanitize_text_field($_POST['abs_gallery']));
        }
    }
}
