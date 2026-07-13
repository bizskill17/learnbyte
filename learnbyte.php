<?php
/**
 * Plugin Name: LearnByte
 * Description: Feed-first micro-learning platform by BizSkill. Create organizations, schools, Learning Bytes, auto-checked Quick Checks, courses, certificates and learner skill scores.
 * Version: 1.3.7
 * Author: BizSkill
 * Text Domain: learnbyte
 */
if (!defined('ABSPATH')) exit;

define('LEARNBYTE_VERSION','1.3.6');
define('LEARNBYTE_DB_VERSION','1.3.6');
define('LEARNBYTE_PATH', plugin_dir_path(__FILE__));
define('LEARNBYTE_URL', plugin_dir_url(__FILE__));
define('LEARNBYTE_FILE', __FILE__);

require_once LEARNBYTE_PATH.'includes/class-learnbyte-activator.php';
require_once LEARNBYTE_PATH.'includes/class-learnbyte-db.php';
require_once LEARNBYTE_PATH.'includes/class-learnbyte-post-types.php';
require_once LEARNBYTE_PATH.'includes/class-learnbyte-shortcodes.php';
require_once LEARNBYTE_PATH.'includes/class-learnbyte-ajax.php';
require_once LEARNBYTE_PATH.'includes/class-learnbyte-github-updater.php';
require_once LEARNBYTE_PATH.'admin/class-learnbyte-admin.php';

register_activation_hook(__FILE__, ['LearnByte_Activator','activate']);

add_action('plugins_loaded', function(){
    // Keep plugin loading lightweight and recovery-safe. Database upgrades run
    // through dbDelta and never perform fragile ALTER statements on every request.
    try {
        if (get_option('learnbyte_db_version') !== LEARNBYTE_DB_VERSION) {
            LearnByte_DB::create_tables();
            LearnByte_DB::repair_legacy_bytes();
            update_option('learnbyte_db_version', LEARNBYTE_DB_VERSION);
        }

        if (get_option('learnbyte_pages_version') !== LEARNBYTE_VERSION) {
            // Do not force-update every managed page on each plugin release.
            // Forced wp_update_post calls can trigger unrelated revision hooks from
            // themes/plugins and are unnecessary when the page is already correct.
            LearnByte_Activator::sync_pages(false);
        }

        // Clear an older transient upgrade notice after a successful upgrade.
        delete_option('learnbyte_last_upgrade_error');
    } catch (Throwable $e) {
        // Do not take the complete WordPress site down if an upgrade encounters
        // an unexpected hosting/database condition. Surface it to administrators.
        update_option('learnbyte_last_upgrade_error', $e->getMessage(), false);
    }

    LearnByte_Post_Types::init();
    LearnByte_Shortcodes::init();
    LearnByte_Ajax::init();
    if (is_admin()) LearnByte_Admin::init();
    LearnByte_GitHub_Updater::init(__FILE__);
});

function learnbyte_is_front_page(){
    if (is_admin()) return false;
    global $post;
    return $post && has_shortcode((string)$post->post_content, 'learnbyte_home')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_schools')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_feed')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_dashboard')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_courses')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_leaderboard')
        || $post && has_shortcode((string)$post->post_content, 'learnbyte_certificates');
}

add_action('wp_enqueue_scripts', function(){
    if (!learnbyte_is_front_page()) return;
    wp_enqueue_style('learnbyte-montserrat','https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap',[],null);
    wp_enqueue_style('dashicons');
    wp_enqueue_style('learnbyte-public', LEARNBYTE_URL.'assets/css/public.css', ['learnbyte-montserrat','dashicons'], LEARNBYTE_VERSION);
    wp_enqueue_script('learnbyte-public', LEARNBYTE_URL.'assets/js/public.js', ['jquery'], LEARNBYTE_VERSION, true);
    wp_localize_script('learnbyte-public','LearnByteAjax',[
        'ajaxurl'=>admin_url('admin-ajax.php'),
        'nonce'=>wp_create_nonce('learnbyte_nonce'),
        'loginUrl'=>wp_login_url(get_permalink()),
        'labels'=>['loginRequired'=>__('Please log in to submit your Quick Check.','learnbyte')]
    ]);
});

add_action('admin_enqueue_scripts', function($hook){
    if (strpos($hook, 'learnbyte') === false) return;
    wp_enqueue_style('learnbyte-admin', LEARNBYTE_URL.'assets/css/admin.css', [], LEARNBYTE_VERSION);
    wp_enqueue_media();
    wp_enqueue_script('learnbyte-admin', LEARNBYTE_URL.'assets/js/admin.js', ['jquery','jquery-ui-sortable'], LEARNBYTE_VERSION, true);
});

add_filter('template_include',function($template){ if(learnbyte_is_front_page()) return LEARNBYTE_PATH.'templates/standalone.php'; return $template;},99);
