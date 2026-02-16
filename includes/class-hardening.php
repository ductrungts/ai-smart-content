<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Hardening {

    const RATE_LIMIT_KEY = 'ai_smart_rate_limit_';
    const LOCK_KEY       = 'ai_smart_lock_';

    public function check_rate_limit() {

        $user_id = get_current_user_id();
        $key = self::RATE_LIMIT_KEY . $user_id;

        $count = (int) get_transient($key);

        if ($count >= 20) {
            return new WP_Error('rate_limit', 'Rate limit exceeded. Try later.');
        }

        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        return true;
    }

    public function lock_process($identifier) {

        $lock = get_transient(self::LOCK_KEY . $identifier);

        if ($lock) return false;

        set_transient(self::LOCK_KEY . $identifier, 1, 60);

        return true;
    }

    public function unlock_process($identifier) {
        delete_transient(self::LOCK_KEY . $identifier);
    }

    public function detect_duplicate($content) {

        global $wpdb;

        $hash = md5($content);

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID FROM $wpdb->posts WHERE post_content LIKE %s LIMIT 1",
                '%' . substr($content,0,100) . '%'
            )
        );

        return $exists ? true : false;
    }

    public function add_internal_links($content) {

        $posts = get_posts([
            'numberposts' => 5,
            'post_status' => 'publish'
        ]);

        foreach ($posts as $post) {
            $keyword = esc_html($post->post_title);
            $link = get_permalink($post->ID);

            if (strpos($content, $keyword) !== false) {
                $content = str_replace(
                    $keyword,
                    '<a href="'.$link.'">'.$keyword.'</a>',
                    $content
                );
            }
        }

        return $content;
    }

    public function analyze_density($content, $keyword) {

        $text = strtolower(strip_tags($content));
        $keyword = strtolower($keyword);

        $word_count = str_word_count($text);
        $keyword_count = substr_count($text, $keyword);

        if ($word_count == 0) return 0;

        return round(($keyword_count / $word_count) * 100, 2);
    }

    public function memory_guard() {

        if (memory_get_usage(true) > 256 * 1024 * 1024) {
            return new WP_Error('memory_limit', 'Memory usage exceeded');
        }

        if (ini_get('max_execution_time') < 60) {
            set_time_limit(120);
        }

        return true;
    }
}
