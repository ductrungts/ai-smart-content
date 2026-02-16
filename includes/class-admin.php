<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
		add_action('add_meta_boxes', [$this, 'add_ai_buttons']);
		add_action('admin_init', [$this, 'register_settings']);
		add_filter('bulk_actions-edit-product', [$this, 'add_bulk_ai_action']);
		add_filter('handle_bulk_actions-edit-product', [$this, 'handle_bulk_ai_action'], 10, 3);
		add_action('admin_post_ai_retry_category', [$this, 'retry_category_job']);
		add_action('admin_post_ai_delete_category', [$this, 'delete_category_job']);
		add_action('admin_init', [$this, 'handle_category_force_run']);

    }

     public function menu() {
        add_menu_page(
            'AI Writer',
            'AI Writer',
            'manage_options',
            'ai-writer',
            [$this, 'generate_page'],
            'dashicons-edit'
        );

        add_submenu_page(
			'ai-writer',
			'Settings',
			'Settings',
			'manage_options',
			'ai-settings',
			[$this, 'settings_page']
		);
		
		add_submenu_page(
			'ai-writer',
			'Rewrite Queue',
			'Rewrite Queue',
			'manage_options',
			'ai-rewrite-queue',
			[$this, 'rewrite_queue_page']
		);
		
		add_submenu_page(
			'ai-writer',
			'Category Queue',
			'Category Queue',
			'manage_options',
			'ai-category-queue',
			[$this, 'category_queue_page']
		);
		
		add_submenu_page(
			'ai-writer',
			'Category Auto',
			'Category Auto',
			'manage_options',
			'ai-category-auto',
			[$this, 'category_auto_page']
		);


    }

    public function assets($hook) {
		
		/*
		if (
			$hook !== 'post.php' &&
			$hook !== 'post-new.php' &&
			$hook !== 'ai-writer_page_ai-rewrite-queue'
		) {
			return;
		}
		*/
	
		wp_enqueue_script(
			'ai-admin-js',
			AI_SMART_CONTENT_URL . 'assets/js/admin.js',
			['jquery'],
			AI_SMART_CONTENT_VERSION,
			true
		);

		wp_localize_script('ai-admin-js', 'AI_WRITER_EDITOR', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('ai_editor_nonce')
		]);
		
		wp_enqueue_style(
			'ai-admin-css',
			AI_SMART_CONTENT_URL . 'assets/css/admin.css',
			[],
			AI_SMART_CONTENT_VERSION
		);
		
		if ($hook === 'ai-writer_page_ai-settings') {

			wp_enqueue_style(
				'ai-admin-css',
				AI_SMART_CONTENT_URL . 'assets/css/admin.css',
				[],
				AI_SMART_CONTENT_VERSION
			);

			wp_enqueue_script(
				'ai-admin-settings',
				AI_SMART_CONTENT_URL . 'assets/js/admin.js',
				['jquery'],
				AI_SMART_CONTENT_VERSION,
				true
			);
		}


	}

	public function category_auto_page() {
		include AI_SMART_CONTENT_PATH . 'templates/category-auto-settings.php';
	}

	
	public function category_queue_page() {
		include AI_SMART_CONTENT_PATH . 'templates/category-queue.php';
	}

    public function generate_page() {
        include AI_SMART_CONTENT_PATH . 'templates/generator-form.php';
    }

    public function settings_page() {
        include AI_SMART_CONTENT_PATH . 'templates/settings-page.php';
    }
	
	public function add_ai_buttons() {

		add_meta_box(
			'ai_smart_writer_box',
			'AI Smart Writer',
			[$this, 'render_ai_buttons'],
			['post', 'product'],
			'side',
			'high'
		);
	}

	public function render_ai_buttons($post) {

		wp_nonce_field('ai_editor_nonce', 'ai_editor_nonce_field');

		echo '<button type="button" class="button button-primary" id="ai-write-new" data-post="'.$post->ID.'">✨ Viết mới bằng AI</button><br><br>';

		echo '<button type="button" class="button" id="ai-rewrite-upgrade" data-post="'.$post->ID.'">🔄 Viết lại nâng cấp</button>';

		echo '<div id="ai-editor-result" style="margin-top:10px;"></div>';
	}
	
	public function register_settings() {

		register_setting(
			'ai_settings',
			'ai_smart_content_api_key',
			[
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => ''
			]
		);

		register_setting(
			'ai_settings',
			'ai_smart_content_model',
			[
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => 'gpt-4o-mini'
			]
		);

		register_setting(
			'ai_settings',
			'ai_smart_content_temp',
			[
				'type' => 'number',
				'sanitize_callback' => 'floatval',
				'default' => 0.7
			]
		);

		register_setting(
			'ai_settings',
			'ai_smart_content_tokens',
			[
				'type' => 'integer',
				'sanitize_callback' => 'intval',
				'default' => 1200
			]
		);

		register_setting(
			'ai_settings',
			'ai_unsplash_key',
			[
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => ''
			]
		);
		
		register_setting(
			'ai_settings',
			'ai_serpapi_key',
			[
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default' => ''
			]
		);
		
		//setting
		register_setting('ai_settings', 'ai_allowed_domain');
		register_setting('ai_settings', 'ai_company_name');
		register_setting('ai_settings', 'ai_company_hotline');
		register_setting('ai_settings', 'ai_custom_prompt');
		register_setting('ai_settings', 'ai_seo_enabled');
		register_setting('ai_settings', 'ai_auto_faq');
		register_setting('ai_settings', 'ai_auto_internal');
		
		
		//core
		register_setting('ai_settings', 'ai_core_prompt_role');
		register_setting('ai_settings', 'ai_core_prompt_keyword_rule');
		register_setting('ai_settings', 'ai_core_prompt_brand_rule');
		register_setting('ai_settings', 'ai_core_prompt_output_rule');
		
		//product
		register_setting('ai_settings', 'ai_product_prompt_structure');
		register_setting('ai_settings', 'ai_product_prompt_seo_logic');
		register_setting('ai_settings', 'ai_product_prompt_extra');
		
		
		//news
		register_setting('ai_settings', 'ai_news_prompt_structure');
		register_setting('ai_settings', 'ai_news_prompt_seo_logic');
		register_setting('ai_settings', 'ai_news_prompt_extra');
		



	}
	public function add_bulk_ai_action($bulk_actions) {

		$bulk_actions['ai_rewrite_queue'] = 'Đưa vào AI Rewrite Queue';

		return $bulk_actions;
	}
	public function handle_bulk_ai_action($redirect_to, $doaction, $post_ids) {

		if ($doaction !== 'ai_rewrite_queue') {
			return $redirect_to;
		}

		global $wpdb;

		$table = $wpdb->prefix . 'ai_keyword_queue';

		foreach ($post_ids as $post_id) {

			$post = get_post($post_id);

			if (!$post) continue;
			$wpdb->insert($table, [
				'post_id' => $post_id,
				'type'    => 'rewrite',
				'status'  => 'pending'
			], [
				'%d',
				'%s',
				'%s'
			]);

		}

		return add_query_arg('ai_queue_added', count($post_ids), $redirect_to);
	}
	

	public function rewrite_queue_page() {
		
		if (isset($_GET['retry'])) {

			$retry_id = intval($_GET['retry']);

			$wpdb->update(
				$table,
				[
					'status' => 'pending',
					'retry_count' => 0,
					'fail_reason' => null
				],
				['id' => $retry_id]
			);
		}

		global $wpdb;
		$table = $wpdb->prefix . 'ai_keyword_queue';

		$status_filter = $_GET['status'] ?? '';

		$where = '';
		if (!empty($status_filter)) {
			$where = $wpdb->prepare("WHERE status = %s", $status_filter);
		}

		$rows = $wpdb->get_results("SELECT * FROM $table $where ORDER BY id DESC LIMIT 100");

		echo '<div class="wrap">';
		echo '<h1 class="wp-heading-inline">Rewrite Queue</h1>';
		
		echo '<div id="ai-queue-stats" style="display:flex;gap:15px;margin:20px 0;flex-wrap:wrap;"></div>';

		echo '<div style="margin:20px 0;">';
		echo '<a href="?page=ai-rewrite-queue" class="button">All</a> ';
		echo '<a href="?page=ai-rewrite-queue&status=pending" class="button">Pending</a> ';
		echo '<a href="?page=ai-rewrite-queue&status=processing" class="button">Processing</a> ';
		echo '<a href="?page=ai-rewrite-queue&status=failed" class="button">Failed</a> ';
		echo '<a href="?page=ai-rewrite-queue&status=permanent_failed" class="button">Permanent Failed</a>';
		echo '<a href="?page=ai-rewrite-queue&status=retry_waiting" class="button">Retry Waiting</a>';

		echo '</div>';

		echo '<table id="ai-rewrite-table" class="widefat fixed striped">';

		echo '<thead><tr>
			<th width="60">ID</th>
			<th>Post</th>
			<th width="120">Status</th>
			<th width="150">Progress</th>
			<th width="80">Retry</th>
			<th>Fail Reason</th>
			<th width="150">Updated</th>
			<th width="100">Action</th>
		</tr></thead><tbody>';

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

			echo '<tr>';
			echo '<td>'.$row->id.'</td>';
			echo '<td>'.$post_html.'</td>';
			echo '<td><span class="status-'.$row->status.'">'.$row->status.'</span></td>';

			echo '<td>
				<div style="background:#f1f1f1;width:100%;height:20px;border-radius:3px;">
					<div style="background:#0073aa;height:20px;width:'.$row->progress.'%;color:#fff;text-align:center;font-size:12px;">
						'.$row->progress.'%
					</div>
				</div>
			</td>';

			echo '<td>'.$row->retry_count.'</td>';
			echo '<td style="font-size:12px;color:#aa0000;">'.esc_html($row->fail_reason).'</td>';
			echo '<td>'.$row->updated_at.'</td>';

			echo '<td>';
			if ($row->status === 'permanent_failed') {
				echo '<a href="'.admin_url('admin.php?page=ai-rewrite-queue&retry='.$row->id).'" class="button button-small">Retry</a>';
			}
			echo '</td>';

			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
	}
	
	//v2 news
	public function retry_category_job() {

		if (!current_user_can('manage_options')) wp_die('No permission');
		check_admin_referer('ai_retry_category');

		global $wpdb;
		$table = $wpdb->prefix . 'ai_category_queue';
		$id = intval($_GET['id']);

		$wpdb->update($table, [
			'status' => 'pending',
			'retry_count' => 0
		], ['id' => $id]);

		wp_redirect(admin_url('admin.php?page=ai-category-queue'));
		exit;
	}
	
	public function delete_category_job() {

		if (!current_user_can('manage_options')) wp_die('No permission');
		check_admin_referer('ai_delete_category');

		global $wpdb;
		$table = $wpdb->prefix . 'ai_category_queue';
		$id = intval($_GET['id']);

		$wpdb->delete($table, ['id' => $id]);

		wp_redirect(admin_url('admin.php?page=ai-category-queue'));
		exit;
	}

	public function handle_category_force_run() {

		if (!isset($_POST['force_run'])) return;
		if (!current_user_can('manage_options')) return;
		check_admin_referer('ai_category_force_run');

		$writer = new AI_Smart_Content_Category_Auto_Writer();
		$writer->process_daily_queue();

		wp_redirect(admin_url('admin.php?page=ai-category-auto'));
		exit;
	}


}
