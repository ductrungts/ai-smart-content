<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Logger {

    public static function log($keyword = '', $status = 'info', $tokens = 0, $error = '') {

        global $wpdb;

        $table = $wpdb->prefix . 'ai_logs';

        $wpdb->insert(
            $table,
            [
                'keyword' => sanitize_text_field($keyword),
                'status'  => sanitize_text_field($status),
                'tokens'  => intval($tokens),
                'error'   => sanitize_text_field($error),
                'created_at' => current_time('mysql')
            ],
            [
                '%s',
                '%s',
                '%d',
                '%s',
                '%s'
            ]
        );
    }
}
