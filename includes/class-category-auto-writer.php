<?php
if (!defined('ABSPATH')) exit;

class AI_Smart_Content_Category_Auto_Writer {

    private $table;

    public function __construct() {

        global $wpdb;
        $this->table = $wpdb->prefix . 'ai_category_queue';

        add_action('ai_category_daily_event', [$this, 'process_daily_queue']);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Table
    |--------------------------------------------------------------------------
    */
    public static function create_table() {

        global $wpdb;
        $table = $wpdb->prefix . 'ai_category_queue';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id BIGINT UNSIGNED NOT NULL,
            keyword VARCHAR(255),
            status VARCHAR(50) DEFAULT 'pending',
            retry_count INT DEFAULT 0,
            scheduled_date DATE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY category_id (category_id),
            KEY status (status),
            KEY scheduled_date (scheduled_date)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /*
    |--------------------------------------------------------------------------
    | Schedule Daily Cron
    |--------------------------------------------------------------------------
    */
    public static function schedule_daily_event() {

    // Xóa cron cũ
		$timestamp = wp_next_scheduled('ai_category_daily_event');
		if ($timestamp) {
			wp_unschedule_event($timestamp, 'ai_category_daily_event');
		}

		$run_time = get_option('ai_category_run_time', '03:00');

		list($hour, $minute) = explode(':', $run_time);

		$current_time = current_time('timestamp');

		$scheduled_time = mktime(
			intval($hour),
			intval($minute),
			0,
			date('n', $current_time),
			date('j', $current_time),
			date('Y', $current_time)
		);

		// Nếu đã qua giờ hôm nay → cộng 1 ngày
		if ($scheduled_time <= $current_time) {
			$scheduled_time += DAY_IN_SECONDS;
		}

		wp_schedule_event(
			$scheduled_time,
			'daily',
			'ai_category_daily_event'
		);
	}

    /*
    |--------------------------------------------------------------------------
    | Generate Queue For Today
    |--------------------------------------------------------------------------
    */
    public function generate_today_queue() {

        $enabled = get_option('ai_category_auto_enable', 0);
        if (!$enabled) return;

        $category_id = intval(get_option('ai_category_auto_category'));
        $per_day = intval(get_option('ai_category_auto_per_day', 1));

        if (!$category_id || !$per_day) return;

        global $wpdb;

        $today = current_time('Y-m-d');

        // count existing jobs today
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table} 
                 WHERE scheduled_date = %s AND category_id = %d",
                $today,
                $category_id
            )
        );

        if ($count >= $per_day) return;

        $missing = $per_day - $count;

        for ($i = 0; $i < $missing; $i++) {

            $wpdb->insert($this->table, [
                'category_id'   => $category_id,
                'keyword'       => null,
                'status'        => 'pending',
                'scheduled_date'=> $today
            ], ['%d','%s','%s','%s']);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Process Daily Queue
    |--------------------------------------------------------------------------
    */
    public function process_daily_queue() {

        if (wp_doing_ajax()) return;

        $this->generate_today_queue();

        global $wpdb;
        $today = current_time('Y-m-d');

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->table}
                 WHERE status = 'pending'
                 AND scheduled_date = %s
                 ORDER BY id ASC
                 LIMIT 3",
                $today
            )
        );

        if (!$rows) return;

        foreach ($rows as $row) {

            $wpdb->update($this->table, [
                'status' => 'processing'
            ], ['id' => $row->id], ['%s'], ['%d']);

            try {

                $post_id = $this->create_category_post($row->category_id);

                if ($post_id) {

                    $wpdb->update($this->table, [
                        'status' => 'done'
                    ], ['id' => $row->id], ['%s'], ['%d']);

                } else {
                    throw new Exception('Post not created');
                }

            } catch (Throwable $e) {

                $retry = intval($row->retry_count) + 1;

                if ($retry >= 3) {
                    $wpdb->update($this->table, [
                        'status' => 'failed',
                        'retry_count' => $retry
                    ], ['id' => $row->id]);
                } else {
                    $wpdb->update($this->table, [
                        'status' => 'pending',
                        'retry_count' => $retry
                    ], ['id' => $row->id]);
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Create Post From Category
    |--------------------------------------------------------------------------
    */
    private function create_category_post($category_id) {

        $category = get_term($category_id, 'category');
        if (!$category) return false;

        $word_count = intval(get_option('ai_category_word_count', 1200));
        $image_count = intval(get_option('ai_category_image_count', 3));

        // Build Prompt
        $prompt = $this->build_category_prompt(
            $category->name,
            $word_count,
            $image_count
        );

        $ai = new AI_Smart_Content_AI_Engine();
        $response = $ai->generate($prompt);

        if (!$response) return false;

        $parsed = $this->parse_ai_output($response);

        if (empty($parsed['title']) || empty($parsed['content'])) {
            return false;
        }

        $post_id = wp_insert_post([
            'post_title'   => sanitize_text_field($parsed['title']),
            'post_content' => wp_kses_post($parsed['content']),
            'post_status'  => 'publish',
            'post_type'    => 'post'
        ]);

        if (is_wp_error($post_id)) return false;

        wp_set_post_categories($post_id, [$category_id]);

        return $post_id;
    }

    /*
    |--------------------------------------------------------------------------
    | Prompt Builder
    |--------------------------------------------------------------------------
    */
    private function build_category_prompt($category_name, $word_count, $image_count) {

        return "
		Bạn là chuyên gia SEO.

		Danh mục: {$category_name}

		Tự tìm 1 chủ đề đang được quan tâm cao.

		Viết bài:
		- {$word_count} từ
		- {$image_count} hình ảnh
		- Chuẩn SEO
		- Có Title, Meta, H1, H2

		Không markdown.
		";
    }

    /*
    |--------------------------------------------------------------------------
    | Parse AI Output
    |--------------------------------------------------------------------------
    */
    private function parse_ai_output($response) {

        $response = preg_replace('/```.*?```/s', '', $response);

        preg_match('/TITLE:(.*?)META:/s', $response, $title);
        preg_match('/CONTENT_HTML:(.*)/s', $response, $content);

        return [
            'title' => trim($title[1] ?? ''),
            'content' => trim($content[1] ?? '')
        ];
    }
}
