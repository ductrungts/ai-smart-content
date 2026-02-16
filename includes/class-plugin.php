<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Plugin {

    private static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    private function includes() {
        require_once AI_SMART_CONTENT_PATH . 'includes/class-admin.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-ai-engine.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-post-generator.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-product-generator.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-seo-builder.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-scheduler.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-ajax.php';
        require_once AI_SMART_CONTENT_PATH . 'includes/class-logger.php';
		require_once AI_SMART_CONTENT_PATH . 'includes/class-enhancer.php';
		require_once AI_SMART_CONTENT_PATH . 'includes/class-hardening.php';
		require_once AI_SMART_CONTENT_PATH . 'includes/class-category-auto-writer.php';
		
    }

    private function init_hooks() {
        new AI_Smart_Content_Admin();
        new AI_Smart_Content_AJAX();
        new AI_Smart_Content_Scheduler();
		new AI_Smart_Content_Category_Auto_Writer();
    }

    public static function activate() {

		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		error_log('AI ACTIVATED');
		
		// Load class manually vì activation chưa chạy includes()
		require_once AI_SMART_CONTENT_PATH . 'includes/class-category-auto-writer.php';

		if (class_exists('AI_Smart_Content_Category_Auto_Writer')) {
			AI_Smart_Content_Category_Auto_Writer::create_table();
			AI_Smart_Content_Category_Auto_Writer::schedule_daily_event();
		}



		// ===== Đảm bảo interval tồn tại trước khi schedule =====
		add_filter('cron_schedules', function($schedules){
			if (!isset($schedules['ai_every_5_minutes'])) {
				$schedules['ai_every_5_minutes'] = [
					'interval' => 300,
					'display'  => 'Every 5 Minutes'
				];
			}
			return $schedules;
		});

		// Force load schedules
		wp_get_schedules();

		// ===== Schedule cron =====
		if (!wp_next_scheduled('ai_smart_content_cron')) {
			wp_schedule_event(time(), 'ai_every_5_minutes', 'ai_smart_content_cron');
		}

		// ===== Tạo bảng nếu cần =====
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$queue_table = $wpdb->prefix . 'ai_keyword_queue';

		$sql = "CREATE TABLE IF NOT EXISTS $queue_table (
			id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			post_id BIGINT UNSIGNED NULL,
			type VARCHAR(50) DEFAULT 'rewrite',
			status VARCHAR(50) DEFAULT 'pending',
			progress INT DEFAULT 0,
			retry_count INT DEFAULT 0,
			next_retry_at DATETIME NULL,
			fail_reason TEXT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NULL,
			KEY post_id (post_id),
			KEY status (status),
			KEY next_retry_at (next_retry_at)
		) $charset;";

		dbDelta($sql);
		
		
	}


    public static function deactivate() {
        wp_clear_scheduled_hook('ai_smart_content_cron');
    }
}
