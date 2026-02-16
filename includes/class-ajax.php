<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_AJAX {

    public function __construct() {
        add_action('wp_ajax_ai_generate', [$this, 'generate']);
        add_action('wp_ajax_ai_bulk_queue', [$this, 'bulk_queue']);
		add_action('wp_ajax_ai_rewrite_post', [$this, 'rewrite_post']);
		add_action('wp_ajax_ai_bulk_now', [$this, 'bulk_now']);
		add_action('wp_ajax_ai_write_new', [$this, 'write_new']);
		add_action('wp_ajax_ai_rewrite_upgrade', [$this, 'rewrite_upgrade']);
		add_action('wp_ajax_ai_get_queue_status', [$this, 'get_queue_status']);
		add_action('wp_ajax_ai_get_queue_stats', [$this, 'get_queue_stats']);
		add_action('wp_ajax_ai_get_next_cron', [$this, 'get_next_cron_time']);
		add_action('wp_ajax_ai_run_queue_now', [$this, 'run_queue_now']);
		add_action('wp_ajax_ai_run_category_now', [$this, 'run_category_now']);

    }

    public function generate() {

        check_ajax_referer('ai_generate_nonce');

        if ( ! current_user_can('edit_posts') ) {
            wp_send_json_error('Permission denied');
        }

        $keyword = sanitize_text_field($_POST['keyword'] ?? '');

        $generator = new AI_Smart_Content_Post_Generator();
        $post_id = $generator->generate($keyword);

        if ( is_wp_error($post_id) ) {
            wp_send_json_error($post_id->get_error_message());
        }

        wp_send_json_success(['post_id'=>$post_id]);
    }

    public function bulk_queue() {

        check_ajax_referer('ai_generate_nonce');

        global $wpdb;
        $table = $wpdb->prefix . 'ai_keyword_queue';

        $keywords = explode("\n", $_POST['keywords']);

        foreach ($keywords as $keyword) {

            $keyword = trim(sanitize_text_field($keyword));

            if (empty($keyword)) continue;

            $wpdb->insert($table, [
                'keyword' => $keyword,
                'type'    => 'post',
                'status'  => 'pending'
            ]);
        }

        wp_send_json_success('Queued');
    }
	
	public function rewrite_post() {

		check_ajax_referer('ai_generate_nonce');

		$post_id = intval($_POST['post_id']);

		$enhancer = new AI_Smart_Content_Enhancer();
		$result = $enhancer->rewrite_post($post_id);

		if (is_wp_error($result)) {
			wp_send_json_error($result->get_error_message());
		}

		wp_send_json_success('Rewritten');
	}

	public function bulk_now() {

		check_ajax_referer('ai_generate_nonce');

		$keywords = explode("\n", $_POST['keywords']);

		$keywords = array_map('sanitize_text_field', $keywords);

		$enhancer = new AI_Smart_Content_Enhancer();

		$results = $enhancer->bulk_generate_now($keywords);

		wp_send_json_success($results);
	}
	
	public function write_new() {

		check_ajax_referer('ai_editor_nonce', 'nonce');

		$post_id = intval($_POST['post_id']);

		$enhancer = new AI_Smart_Content_Enhancer();

		$result = $enhancer->write_new_full($post_id);

		if (is_wp_error($result)) {
			wp_send_json_error($result->get_error_message());
		}

		wp_send_json_success('Done');
	}

	public function rewrite_upgrade() {

		check_ajax_referer('ai_editor_nonce', 'nonce');

		$post_id = intval($_POST['post_id']);

		$enhancer = new AI_Smart_Content_Enhancer();

		$result = $enhancer->rewrite_upgrade($post_id);

		if (is_wp_error($result)) {
			wp_send_json_error($result->get_error_message());
		}

		wp_send_json_success('Upgraded');
	}
	
	
	public function get_queue_status() {

		if (!current_user_can('manage_options')) {
			wp_send_json_error('Permission denied');
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ai_keyword_queue';

		$rows = $wpdb->get_results(
			"SELECT * FROM $table ORDER BY id DESC LIMIT 50"
		);

		$data = [];

		foreach ($rows as $row) {

			if ($row->post_id) {

				$post_title = get_the_title($row->post_id);
				$edit_link  = get_edit_post_link($row->post_id);
				$view_link  = get_permalink($row->post_id);

				$post_html = '<strong>'.$post_title.'</strong><br>
					<a href="'.$edit_link.'" target="_blank">✏ Edit</a> | 
					<a href="'.$view_link.'" target="_blank">👁 View</a>';

			} else {
				$post_html = '-';
			}

			$data[] = [
				'id' => $row->id,
				'post_html' => $post_html,
				'status' => $row->status,
				'progress' => $row->progress,
				'retry_count' => $row->retry_count,
				'fail_reason' => $row->fail_reason,
				'updated_at' => $row->updated_at
			];
		}

		wp_send_json_success($data);
	}


	public function get_queue_stats() {

		if (!current_user_can('manage_options')) {
			wp_send_json_error('Permission denied');
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ai_keyword_queue';

		$stats = [
			'total' => $wpdb->get_var("SELECT COUNT(*) FROM $table"),
			'pending' => $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='pending'"),
			'processing' => $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='processing'"),
			'retry_waiting' => $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='retry_waiting'"),
			'done' => $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='done'"),
			'failed' => $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='permanent_failed'")
		];

		$stats['success_rate'] = $stats['total'] > 0
			? round(($stats['done'] / $stats['total']) * 100, 2)
			: 0;

		wp_send_json_success($stats);
	}
	
	//queue category 
	public function run_queue_now() {

		check_ajax_referer('ai_editor_nonce', 'nonce');

		$scheduler = new AI_Smart_Content_Scheduler();
		$scheduler->process_queue();

		wp_send_json_success('Queue executed');
	}
	
	public function get_next_cron_time() {

		$next = wp_next_scheduled('ai_smart_content_cron');

		if (!$next) {
			wp_send_json_error('Cron chưa được schedule');
		}

		wp_send_json_success([
			'timestamp' => $next,
			'formatted' => date('Y-m-d H:i:s', $next),
			'now'       => current_time('timestamp')
		]);
	}
	
	public function run_category_now() {

		if (!current_user_can('manage_options')) {
			wp_send_json_error('Permission denied');
		}

		check_ajax_referer('ai_editor_nonce', 'nonce');

		$writer = new AI_Smart_Content_Category_Auto_Writer();
		$writer->process_daily_queue();

		wp_send_json_success('Category queue executed');
	}



}
