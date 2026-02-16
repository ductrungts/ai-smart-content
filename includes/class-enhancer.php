<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Enhancer {

    private $ai;

    public function __construct() {
        $this->ai = new AI_Smart_Content_AI_Engine();
    }

    public function spin_content($content) {

        $prompt = "Rewrite the following content with different sentence structure,
        keep meaning same, improve SEO and readability:

        {$content}";

        return $this->ai->generate($prompt);
    }

    public function rewrite_post($post_id) {

        $post = get_post($post_id);
        if (!$post) return new WP_Error('invalid_post', 'Post not found');

        $new_content = $this->spin_content($post->post_content);

        if (is_wp_error($new_content)) return $new_content;

        wp_update_post([
            'ID' => $post_id,
            'post_content' => $new_content
        ]);

        return true;
    }

    public function generate_image($keyword, $post_id) {

        $api_key = get_option('ai_smart_content_api_key');

        $response = wp_remote_post('https://api.openai.com/v1/images/generations', [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => wp_json_encode([
                'model' => 'gpt-image-1',
                'prompt' => "Create realistic blog featured image about {$keyword}",
                'size' => '1024x1024'
            ]),
            'timeout' => 60
        ]);

        if ( is_wp_error($response) ) return;

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if ( empty($data['data'][0]['b64_json']) ) return;

        $image_data = base64_decode($data['data'][0]['b64_json']);

        $upload = wp_upload_bits( uniqid() . '.png', null, $image_data );

        if ( ! $upload['error'] ) {

            $attachment = [
                'post_mime_type' => 'image/png',
                'post_title'     => sanitize_file_name($keyword),
                'post_status'    => 'inherit'
            ];

            $attach_id = wp_insert_attachment($attachment, $upload['file'], $post_id);

            require_once ABSPATH . 'wp-admin/includes/image.php';
            $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
            wp_update_attachment_metadata($attach_id, $attach_data);

            set_post_thumbnail($post_id, $attach_id);
        }
    }

    public function bulk_generate_now($keywords = []) {

        $results = [];

        foreach ($keywords as $keyword) {

            $generator = new AI_Smart_Content_Post_Generator();

            $post_id = $generator->generate($keyword);

            if (!is_wp_error($post_id)) {
                $this->generate_image($keyword, $post_id);
                $results[] = $post_id;
            }
        }

        return $results;
    }
	
	public function write_new_full($post_id) {

		$post = get_post($post_id);
		if (!$post) return new WP_Error('invalid', 'Invalid post');

		$title = sanitize_text_field($post->post_title);

		$prompt = "Write a completely new SEO optimized article about {$title}.
		Include headings, FAQ and call to action.";

		$content = $this->ai->generate($prompt);

		if (is_wp_error($content)) return $content;

		$content = $this->add_serpapi_images_to_content($title, $post_id, $content);

		wp_update_post([
			'ID' => $post_id,
			'post_content' => $content
		]);

		return true;
	}

	public function rewrite_upgrade($post_id) {

		$post = get_post($post_id);
		if (!$post) return new WP_Error('invalid', 'Invalid post');

		$seo_enabled = get_option('ai_seo_enabled', 0);

		if ($seo_enabled) {
			$prompt = $this->build_dynamic_prompt($post_id);
		} else {
			$prompt = "Viết lại nội dung tự nhiên, không tối ưu SEO.\n\n" . $post->post_content;
		}

		$content = $this->ai->generate($prompt);
		
		if (get_option('ai_auto_internal', 0)) {
			$content = $this->auto_internal_links($content, $post_id);
		}

		if (get_option('ai_auto_faq', 0)) {
			$content = $this->add_faq_schema($content);
		}

		if (is_wp_error($content)) return $content;

		$content = $this->add_serpapi_images_to_content($post->post_title, $post_id, $content);
		//$content = $this->ai_content_firewall($content);
		$content = $this->clean_ai_response($content);	
		wp_update_post([
			'ID' => $post_id,
			'post_content' => $content
		]);

		return true;
	}
	

	private function get_unsplash_images($keyword) {

		$access_key = get_option('ai_unsplash_key');

		if (empty($access_key)) {
			return [];
		}

		$response = wp_remote_get(
			'https://api.unsplash.com/search/photos?query=' .
			urlencode($keyword) .
			'&per_page=3&orientation=landscape',
			[
				'headers' => [
					'Authorization' => 'Client-ID ' . $access_key
				],
				'timeout' => 20
			]
		);

		if (is_wp_error($response)) {
			return [];
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);

		if (empty($data['results'])) {
			return [];
		}

		$images = [];

		foreach ($data['results'] as $item) {
			$images[] = esc_url($item['urls']['regular']);
		}

		return $images;
	}

	private function sideload_image($image_url, $post_id, $alt_text) {

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url($image_url);

		if (is_wp_error($tmp)) {
			return false;
		}

		$file_array = [
			'name'     => basename($image_url) . '.jpg',
			'tmp_name' => $tmp
		];

		$id = media_handle_sideload($file_array, $post_id);

		if (is_wp_error($id)) {
			@unlink($tmp);
			return false;
		}

		update_post_meta($id, '_wp_attachment_image_alt', $alt_text);

		return $id;
	}
	
	private function add_images_to_content($keyword, $post_id, $content) {

		$images = $this->get_unsplash_images($keyword);

		if (count($images) < 1) {
			return $content;
		}

		$inserted_images = [];

		foreach ($images as $index => $img_url) {

			$attachment_id = $this->sideload_image(
				$img_url,
				$post_id,
				$keyword . ' - Hình ảnh minh họa'
			);

			if ($attachment_id) {
				$inserted_images[] = wp_get_attachment_url($attachment_id);

				if ($index == 0) {
					set_post_thumbnail($post_id, $attachment_id);
				}
			}
		}

		if (count($inserted_images) < 2) {
			return $content;
		}

		$paragraphs = explode('</p>', $content);

		if (count($paragraphs) < 3) {
			return $content;
		}

		$paragraphs[1] .= '<p><img src="' . esc_url($inserted_images[1]) . '" alt="' . esc_attr($keyword) . '" loading="lazy"></p>';

		if (isset($inserted_images[2])) {
			$paragraphs[count($paragraphs)-2] .= '<p><img src="' . esc_url($inserted_images[2]) . '" alt="' . esc_attr($keyword) . '" loading="lazy"></p>';
		}

		return implode('</p>', $paragraphs);
	}
	
	private function get_google_images_serpapi($keyword) {

		$api_key = get_option('ai_serpapi_key');

		if (empty($api_key)) {
			return [];
		}

		$url = 'https://serpapi.com/search.json?' . http_build_query([
			'engine'  => 'google_images',
			'q'       => $keyword,
			'api_key' => $api_key,
			'ijn'     => 0
		]);

		$response = wp_remote_get($url, ['timeout' => 20]);

		if (is_wp_error($response)) {
			return [];
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);

		if (empty($data['images_results'])) {
			return [];
		}

		$images = [];

		foreach ($data['images_results'] as $img) {
			if (!empty($img['original'])) {
				$images[] = esc_url_raw($img['original']);
			}

			if (count($images) >= 3) break;
		}

		return $images;
	}


	private function download_to_media_library($image_url, $post_id, $alt_text) {

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Tải file tạm
		$tmp = download_url($image_url, 30);

		if (is_wp_error($tmp)) {
			return false;
		}

		// Lấy tên file từ URL
		$file_name = basename(parse_url($image_url, PHP_URL_PATH));

		if (empty($file_name)) {
			$file_name = uniqid('image_') . '.jpg';
		}

		$file_array = [
			'name'     => sanitize_file_name($file_name),
			'tmp_name' => $tmp
		];

		// Đưa vào Media Library
		$attachment_id = media_handle_sideload($file_array, $post_id);

		if (is_wp_error($attachment_id)) {
			@unlink($tmp);
			return false;
		}

		// Thêm ALT SEO
		update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));

		return $attachment_id;
	}

	private function add_serpapi_images_to_content($keyword, $post_id, $content) {

		$images = $this->get_google_images_serpapi($keyword);

		if (empty($images)) {
			return $content;
		}

		$uploaded_images = [];

		foreach ($images as $index => $image_url) {

			$attachment_id = $this->download_to_media_library(
				$image_url,
				$post_id,
				$keyword . ' - Hình ảnh minh họa'
			);

			if ($attachment_id) {

				$uploaded_images[] = wp_get_attachment_url($attachment_id);

				if ($index === 0) {
					set_post_thumbnail($post_id, $attachment_id);
				}
			}
		}

		if (empty($uploaded_images)) {
			return $content;
		}

		// CHÈN SAU H2 ĐẦU TIÊN
		if (isset($uploaded_images[1])) {
			$content = preg_replace(
				'/(<h2[^>]*>.*?<\/h2>)/i',
				'$1<p><img src="'.esc_url($uploaded_images[1]).'" alt="'.esc_attr($keyword).'" loading="lazy"></p>',
				$content,
				1
			);
		}

		// CHÈN ẢNH CUỐI BÀI
		if (isset($uploaded_images[2])) {
			$content .= '<p><img src="'.esc_url($uploaded_images[2]).'" alt="'.esc_attr($keyword).'" loading="lazy"></p>';
		}

		return $content;
	}

	private function ai_content_firewall($content) {

		$allowed_domain = get_option('ai_allowed_domain');
		$company_name   = get_option('ai_company_name');
		$hotline        = get_option('ai_company_hotline');

		$violations = [];

		// 1️⃣ Detect domain khác
		preg_match_all('/https?:\/\/([^\s"]+)/i', $content, $matches);

		if (!empty($matches[1])) {
			foreach ($matches[1] as $domain) {
				if ($allowed_domain && stripos($domain, $allowed_domain) === false) {
					$violations[] = 'External domain: '.$domain;
					$content = str_replace($domain, $allowed_domain, $content);
				}
			}
		}

		// 2️⃣ Detect số điện thoại khác
		preg_match_all('/0\d{9,10}/', $content, $phones);

		if (!empty($phones[0])) {
			foreach ($phones[0] as $phone) {
				if ($hotline && $phone !== $hotline) {
					$violations[] = 'External phone: '.$phone;
					$content = str_replace($phone, $hotline, $content);
				}
			}
		}

		// 3️⃣ Detect brand lạ
		if ($company_name) {
			if (stripos($content, 'Nông Nghiệp Phố') !== false) {
				$violations[] = 'External brand detected';
				$content = str_replace('Nông Nghiệp Phố', $company_name, $content);
			}
		}

		// 4️⃣ Log nếu vi phạm
		if (!empty($violations)) {
			error_log('AI FIREWALL VIOLATION: '.implode(', ', $violations));
		}

		return $content;
	}
	
	private function build_dynamic_prompt($post_id) {

		$post = get_post($post_id);
		$title = $post->post_title;
		$content = $post->post_content;

		// ===== CORE BLOCK =====
		$core = get_option('ai_core_prompt_role');
		$keyword = get_option('ai_core_prompt_keyword_rule');
		$brand = get_option('ai_core_prompt_brand_rule');
		$output = get_option('ai_core_prompt_output_rule');
		
		//setting
		$ai_allowed_domain 	= get_option('ai_allowed_domain');
		$ai_company_name 	= get_option('ai_company_name');
		$ai_company_hotline = get_option('ai_company_hotline');

		// ===== TYPE-SPECIFIC BLOCK =====
		if ($post->post_type === 'product') {

			$structure = get_option('ai_product_prompt_structure');
			$seo_logic = get_option('ai_product_prompt_seo_logic');
			$extra = get_option('ai_product_prompt_extra');

		} else {

			$structure = get_option('ai_news_prompt_structure');
			$seo_logic = get_option('ai_news_prompt_seo_logic');
			$extra = get_option('ai_news_prompt_extra');
		}

		$prompt = "
		[Allowed_Domain]
		{$ai_allowed_domain}
		
		[Brand_Name]
		{$ai_company_name}
		
		[Hotline]
		{$ai_company_hotline}
		
		[SEO_CORE]
		{$core}

		[KEYWORD_RULE]
		{$keyword}

		TIÊU ĐỀ GỐC:
		{$title}

		[STRUCTURE]
		{$structure}

		[SEO_LOGIC]
		{$seo_logic}

		[EXTRA_RULE]
		{$extra}

		[BRAND_RULE]
		{$brand}

		[OUTPUT_RULE]
		{$output}

		NỘI DUNG CŨ (nếu có):
		{$content}

		";
	
		if (get_option('ai_auto_faq', 0)) {
			$prompt .= "\nCuối bài phải có phần FAQ gồm 3-5 câu hỏi liên quan.";
		}
		return $prompt;
	}

	private function add_faq_schema($content) {

		preg_match_all('/<h3>(.*?)<\/h3>\s*<p>(.*?)<\/p>/s', $content, $matches);

		if (empty($matches[1])) return $content;

		$faq = [];

		foreach ($matches[1] as $index => $question) {
			$faq[] = [
				"@type" => "Question",
				"name" => strip_tags($question),
				"acceptedAnswer" => [
					"@type" => "Answer",
					"text" => strip_tags($matches[2][$index])
				]
			];
		}

		$schema = [
			"@context" => "https://schema.org",
			"@type" => "FAQPage",
			"mainEntity" => $faq
		];

		$content .= '<script type="application/ld+json">' .
			wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
			'</script>';

		return $content;
	}

	private function auto_internal_links($content, $current_post_id) {

		$count = intval(get_option('ai_internal_link_count', 3));
		$strategy = get_option('ai_internal_link_strategy', 'related');

		if ($count <= 0) return $content;

		$args = [
			'post_type'      => ['post','product'],
			'posts_per_page' => $count,
			'post__not_in'   => [$current_post_id]
		];

		if ($strategy === 'latest') {
			$args['orderby'] = 'date';
		}
		elseif ($strategy === 'random') {
			$args['orderby'] = 'rand';
		}
		else {
			// related by title keyword
			$post = get_post($current_post_id);
			$args['s'] = $post->post_title;
		}

		$query = new WP_Query($args);

		if (!$query->have_posts()) return $content;

		foreach ($query->posts as $related) {

			$title = $related->post_title;
			$url   = get_permalink($related->ID);

			// Chèn anchor text tự nhiên
			$pattern = '/\b('.preg_quote($title,'/').')\b/i';

			if (preg_match($pattern, $content)) {

				$content = preg_replace(
					$pattern,
					'<a href="'.esc_url($url).'">$1</a>',
					$content,
					1
				);

			} else {

				// Nếu không có từ khớp → chèn cuối H2
				$content = preg_replace(
					'/(<h2[^>]*>.*?<\/h2>)/i',
					'$1<p>Xem thêm: <a href="'.esc_url($url).'">'.$title.'</a></p>',
					$content,
					1
				);
			}
		}

		wp_reset_postdata();

		return $content;
	}

	private function clean_ai_response($content) {

		// Remove ```html or ```
		$content = preg_replace('/```html/i', '', $content);
		$content = preg_replace('/```/i', '', $content);

		// Remove leading/trailing quotes
		$content = trim($content, '"');

		// Trim whitespace
		$content = trim($content);

		return $content;
	}
}
