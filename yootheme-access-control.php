<?php
/**
 * Plugin Name: YooTheme Access Control
 * Plugin URI: https://github.com/pduke7/YooTheme-Access-Control-wp
 * Description: Restricts YooTheme Builder access to administrators only. Blocks all other user roles from accessing YooTheme functionality, and hides + locks Builder pages and core shop pages for them.
 * Version: 1.1.0
 * Author: {uv}-ultravintage
 * License: GPL v2 or later
 * Text Domain: yootheme-access-control
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 7.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('YOOTHEME_ACCESS_CONTROL_VERSION', '1.1.0');
define('YOOTHEME_ACCESS_CONTROL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('YOOTHEME_ACCESS_CONTROL_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include Plugin Update Checker library
require YOOTHEME_ACCESS_CONTROL_PLUGIN_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Main plugin class
 */
class YooThemeAccessControl {

    public function __construct() {
        // Load text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Hide YooTheme Builder for non-admin roles - load early to prevent flash
        add_action('admin_enqueue_scripts', array($this, 'hide_yootheme_builder_for_non_admins'), 1);

        // Block YooTheme Builder access for non-admin roles
        add_action('init', array($this, 'block_yootheme_builder_access'));

        // Show admin notice when access is blocked
        add_action('admin_notices', array($this, 'show_blocked_notice'));

        // Protected pages (Builder layouts + core shop pages): locked and hidden for non-admins
        add_filter('map_meta_cap', array($this, 'lock_protected_posts'), 10, 4);
        add_action('pre_get_posts', array($this, 'hide_protected_posts'));
        add_filter('wp_count_posts', array($this, 'fix_post_counts'), 10, 3);
        // Belt and braces: never let a non-admin save over a Builder layout
        add_filter('wp_insert_post_data', array($this, 'keep_builder_content'), 99, 2);
    }

    /**
     * Does this content hold a YooTheme Builder layout? (YooTheme stores it as a JSON comment in post_content)
     */
    public static function has_builder_layout($content) {
        return is_string($content) && strpos($content, '<!-- {"type":"layout"') !== false;
    }

    /**
     * IDs of protected posts: every post/page with a Builder layout, the front and posts pages,
     * and the WooCommerce shop / cart / checkout / account pages. Filter: yootheme_access_control_protected_ids.
     */
    public static function protected_ids() {
        static $ids = null;
        if ($ids !== null) {
            return $ids;
        }
        global $wpdb;
        $ids = array_map('intval', $wpdb->get_col(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_content LIKE '%<!-- {\"type\":\"layout\"%'"
        ));
        foreach (array('page_on_front', 'page_for_posts', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id',
                       'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id') as $option) {
            $id = (int) get_option($option);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique(array_map('intval', (array) apply_filters('yootheme_access_control_protected_ids', $ids))));
        return $ids;
    }

    private static function is_restricted_user($user_id = null) {
        return $user_id ? !user_can($user_id, 'administrator') : !current_user_can('administrator');
    }

    /**
     * Non-admins cannot edit, delete or publish protected posts — anywhere (screens, quick edit, REST, admin bar link).
     */
    public function lock_protected_posts($caps, $cap, $user_id, $args) {
        if (!in_array($cap, array('edit_post', 'delete_post', 'publish_post'), true) || empty($args[0])) {
            return $caps;
        }
        if (user_can($user_id, 'administrator')) {
            return $caps;
        }
        $post_id = (int) $args[0];
        if (in_array($post_id, self::protected_ids(), true) || self::has_builder_layout(get_post_field('post_content', $post_id, 'raw'))) {
            return array('do_not_allow');
        }
        return $caps;
    }

    /**
     * Remove protected posts from the admin lists of non-admins.
     */
    public function hide_protected_posts($query) {
        if (!is_admin() || !$query->is_main_query() || !self::is_restricted_user()) {
            return;
        }
        global $pagenow;
        if ($pagenow !== 'edit.php') {
            return;
        }
        $type = $query->get('post_type') ?: 'post';
        if (!in_array($type, array('page', 'post'), true)) {
            return;
        }
        $ids = self::protected_ids();
        if ($ids) {
            $query->set('post__not_in', array_merge((array) $query->get('post__not_in'), $ids));
        }
    }

    /**
     * Keep the status counts above the list (All / Published / Drafts) in line with what non-admins see.
     */
    public function fix_post_counts($counts, $type, $perm) {
        if (!is_admin() || !in_array($type, array('page', 'post'), true) || !self::is_restricted_user()) {
            return $counts;
        }
        $ids = self::protected_ids();
        if (!$ids) {
            return $counts;
        }
        $counts = clone $counts;
        foreach ($ids as $id) {
            $post = get_post($id);
            if ($post && $post->post_type === $type && isset($counts->{$post->post_status}) && $counts->{$post->post_status} > 0) {
                $counts->{$post->post_status}--;
            }
        }
        return $counts;
    }

    /**
     * Without unfiltered_html, WordPress' HTML filter rewrites the quotes inside the Builder JSON and breaks the layout.
     * A non-admin save can never replace a stored Builder layout.
     */
    public function keep_builder_content($data, $postarr) {
        if (empty($postarr['ID']) || !self::is_restricted_user()) {
            return $data;
        }
        $old = get_post_field('post_content', (int) $postarr['ID'], 'raw');
        if (self::has_builder_layout($old)) {
            $data['post_content'] = wp_slash($old);
        }
        return $data;
    }

    /**
     * Load plugin text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('yootheme-access-control', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Hide YooTheme Builder for non-admin roles
     */
    public function hide_yootheme_builder_for_non_admins() {
        // Check if current user is NOT an administrator
        if (!current_user_can('administrator')) {
            // Add CSS inline to load immediately
            wp_add_inline_style('wp-admin', '
                /* Hide YooTheme Builder button for non-admins - load immediately */
                /* Classic editor media button (YooTheme Pro 4.x and 5.x) */
                .wp-media-buttons a[href*="customizer"][href*="builder"],
                .wp-media-buttons a[href*="action=kernel"][href*="section=builder"],
                /* Block editor button (YooTheme Pro 5.x injects .tm-editor/.tm-button) */
                .tm-editor,
                a.tm-button[href*="yootheme=customizer"],
                a.tm-button[href*="action=kernel"] {
                    display: none !important;
                }
            ');
            
            // Add JavaScript as backup (but CSS should handle it)
            wp_add_inline_script('jquery', '
                jQuery(document).ready(function($) {
                    // Hide YooTheme Builder button as backup
                    $(".wp-media-buttons a").each(function() {
                        var text = $(this).text();
                        var href = $(this).attr("href");
                        if (text.indexOf("YOOtheme Builder") !== -1 ||
                            (href && href.indexOf("customizer") !== -1 && href.indexOf("builder") !== -1)) {
                            $(this).hide();
                        }
                    });
                });
            ');
        }
    }
    
    /**
     * Block YooTheme Builder access for non-admin roles
     */
    public function block_yootheme_builder_access() {
        // Check if current user is NOT an administrator
        if (!current_user_can('administrator')) {
            // Get current URL and sanitize it
            $current_url = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
            $current_url_lower = strtolower($current_url);
            
            // Don't block our own redirect destination page
            if (strpos($current_url_lower, 'yootheme_blocked=1') !== false) {
                return;
            }
            
            // Only block if this is actually a YooTheme URL, not our redirect destination
            $is_yootheme_url = false;
            
            // Check if this is a YooTheme Builder request
            if (strpos($current_url_lower, 'admin-ajax.php') !== false && 
                strpos($current_url_lower, 'action=kernel') !== false &&
                strpos($current_url_lower, 'section=builder') !== false) {
                $is_yootheme_url = true;
            }
            
            // Block YooTheme menu URLs (admin-ajax.php with kernel action)
            if (strpos($current_url_lower, 'admin-ajax.php') !== false && 
                strpos($current_url_lower, 'action=kernel') !== false &&
                strpos($current_url_lower, 'p=customizer') !== false) {
                $is_yootheme_url = true;
            }
            
            // Also check for customizer URLs that might be YooTheme Builder
            if (strpos($current_url_lower, 'customizer') !== false && 
                strpos($current_url_lower, 'builder') !== false) {
                $is_yootheme_url = true;
            }
            
            // Block YooTheme menu URLs (left admin menu)
            if (strpos($current_url_lower, 'admin.php') !== false && 
                strpos($current_url_lower, 'page=yootheme') !== false) {
                $is_yootheme_url = true;
            }
            
            // Block any other YooTheme related URLs
            if (strpos($current_url_lower, 'yootheme') !== false && 
                (strpos($current_url_lower, 'admin') !== false || strpos($current_url_lower, 'wp-admin') !== false)) {
                $is_yootheme_url = true;
            }
            
            // Only redirect if this is actually a YooTheme URL
            if ($is_yootheme_url) {
                // Create a nonce for the blocked message
                $nonce = wp_create_nonce('yootheme_blocked_notice');
                // Block access and redirect to admin with error message
                wp_redirect(admin_url('edit.php?post_type=post&yootheme_blocked=1&_wpnonce=' . $nonce));
                exit;
            }
        }
    }
    
    /**
     * Show admin notice when access is blocked
     */
    public function show_blocked_notice() {
        // Check if current user is NOT an administrator
        if (!current_user_can('administrator')) {
            // Check if we're on the blocked page
            if (isset($_GET['yootheme_blocked']) && $_GET['yootheme_blocked'] === '1') {
                // Verify nonce for security
                if (isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'yootheme_blocked_notice')) {
                    echo '<div class="notice notice-error"><p><strong>' . esc_html__('Access Denied:', 'yootheme-access-control') . '</strong> ' . esc_html__('YooTheme Builder access is restricted to administrators only.', 'yootheme-access-control') . '</p></div>';
                }
            }
        }
    }
}

// Initialize the plugin
new YooThemeAccessControl();

// Initialize update checker
$updateChecker = PucFactory::buildUpdateChecker(
    'https://github.com/pduke7/YooTheme-Access-Control-wp',
    __FILE__,
    'yootheme-access-control'
);

// Set the branch that contains the stable release
$updateChecker->setBranch('main');

// Optional: If your GitHub repo is private, you can set an access token
// $updateChecker->setAuthentication('your-token-here'); 