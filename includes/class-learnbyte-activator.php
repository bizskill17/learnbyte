<?php
if (!defined('ABSPATH')) exit;

class LearnByte_Activator {
    public static function activate(){
        LearnByte_DB::create_tables();
        update_option('learnbyte_db_version', LEARNBYTE_DB_VERSION);
        LearnByte_Post_Types::register();
        self::sync_pages(false);
        if (!get_option('learnbyte_theme_primary')) update_option('learnbyte_theme_primary','#6d5dfc');
        flush_rewrite_rules();
    }

    /**
     * Create or repair the frontend pages managed by LearnByte.
     *
     * Older versions only created pages during first activation. Therefore,
     * existing pages could keep outdated shortcode content after a plugin update.
     * This method safely refreshes the page title, slug, status and shortcode.
     */
    public static function sync_pages($force = false){
        $definitions = self::page_definitions();
        $saved_ids   = (array) get_option('learnbyte_page_ids', []);
        $changed     = false;

        foreach ($definitions as $key => $page) {
            $page_id = isset($saved_ids[$key]) ? absint($saved_ids[$key]) : 0;
            $existing = $page_id ? get_post($page_id) : null;

            if (!$existing || $existing->post_type !== 'page') {
                $existing = get_page_by_path($page['slug'], OBJECT, 'page');
            }

            $postarr = [
                'post_title'   => $page['title'],
                'post_name'    => $page['slug'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => $page['shortcode'],
                'comment_status' => 'closed',
            ];

            if ($existing) {
                $page_id = (int) $existing->ID;
                $needs_update = $force
                    || $existing->post_title !== $page['title']
                    || $existing->post_name !== $page['slug']
                    || trim((string) $existing->post_content) !== $page['shortcode']
                    || $existing->post_status !== 'publish';

                if ($needs_update) {
                    $postarr['ID'] = $page_id;
                    $result = wp_update_post(wp_slash($postarr), true);
                    if (!is_wp_error($result)) $changed = true;
                }
            } else {
                $result = wp_insert_post(wp_slash($postarr), true);
                if (!is_wp_error($result)) {
                    $page_id = (int) $result;
                    $changed = true;
                }
            }

            if ($page_id) {
                $saved_ids[$key] = $page_id;
                update_post_meta($page_id, '_learnbyte_managed_page', $key);
                update_post_meta($page_id, '_wp_page_template', 'default');
            }
        }

        update_option('learnbyte_page_ids', $saved_ids, false);
        update_option('learnbyte_pages_version', LEARNBYTE_VERSION, false);

        if ($changed) flush_rewrite_rules(false);
        return $saved_ids;
    }

    public static function page_definitions(){
        return [
            'home' => [
                'slug' => 'learnbyte',
                'title' => 'LearnByte',
                'shortcode' => '[learnbyte_home]',
            ],
            'schools' => [
                'slug' => 'learnbyte-schools',
                'title' => 'LearnByte Schools',
                'shortcode' => '[learnbyte_schools]',
            ],
            'feed' => [
                'slug' => 'learnbyte-feed',
                'title' => 'Learning Feed',
                'shortcode' => '[learnbyte_feed]',
            ],
            'dashboard' => [
                'slug' => 'learnbyte-dashboard',
                'title' => 'Learner Dashboard',
                'shortcode' => '[learnbyte_dashboard]',
            ],
            'courses' => [
                'slug' => 'learnbyte-courses',
                'title' => 'Learning Paths',
                'shortcode' => '[learnbyte_courses]',
            ],
            'leaderboard' => [
                'slug' => 'learnbyte-leaderboard',
                'title' => 'Leaderboard',
                'shortcode' => '[learnbyte_leaderboard]',
            ],
            'certificates' => [
                'slug' => 'learnbyte-certificates',
                'title' => 'Certificates',
                'shortcode' => '[learnbyte_certificates]',
            ],
        ];
    }
}
