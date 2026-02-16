<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Scheduler {

    public function __construct() {
        add_filter('cron_schedules', [$this, 'add_interval']);
        add_action('ai_smart_content_cron', [$this, 'process_queue']);
		
    }

    public function add_interval($schedules) {
        $schedules['ai_every_5_minutes'] = [
            'interval' => 300,
            'display'  => 'Every 5 Minutes'
        ];
        return $schedules;
    }

    public function process_queue() {
		error_log('AI CRON TRIGGERED');

		if (wp_doing_ajax()) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ai_keyword_queue';

		// Lấy job pending hoặc retry tới thời điểm
		$rows = $wpdb->get_results(
			"SELECT * FROM $table
			 WHERE 
				status = 'pending'
				OR (
					status = 'retry_waiting'
					AND next_retry_at IS NOT NULL
					AND next_retry_at <= NOW()
				)
			 ORDER BY id ASC
			 LIMIT 3"
		);

		if (empty($rows)) {
			return;
		}

		foreach ($rows as $row) {

			$wpdb->update(
				$table,
				[
					'status'     => 'processing',
					'progress'   => 10,
					'updated_at' => current_time('mysql')
				],
				['id' => $row->id]
			);

			try {

				if ($row->type === 'rewrite' && !empty($row->post_id)) {

					(new AI_Smart_Content_Enhancer())
						->rewrite_upgrade(intval($row->post_id));
				}

				$wpdb->update(
					$table,
					[
						'status'     => 'done',
						'progress'   => 100,
						'updated_at' => current_time('mysql')
					],
					['id' => $row->id]
				);

			} catch (Throwable $e) {

				$retry = intval($row->retry_count) + 1;

				if ($retry >= 3) {

					$wpdb->update(
						$table,
						[
							'status'       => 'permanent_failed',
							'retry_count'  => $retry,
							'fail_reason'  => $e->getMessage(),
							'progress'     => 0,
							'updated_at'   => current_time('mysql')
						],
						['id' => $row->id]
					);

				} else {

					$wpdb->update(
						$table,
						[
							'status'        => 'retry_waiting',
							'retry_count'   => $retry,
							'fail_reason'   => $e->getMessage(),
							'next_retry_at' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
							'progress'      => 0,
							'updated_at'    => current_time('mysql')
						],
						['id' => $row->id]
					);
				}
			}
		}
	}

}
