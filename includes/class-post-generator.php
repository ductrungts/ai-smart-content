<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Post_Generator {

    public function generate($keyword, $secondary = '', $length = 1000, $tone = 'professional') {

		$hardening = new AI_Smart_Content_Hardening();

		if (is_wp_error($hardening->check_rate_limit())) {
			return $hardening->check_rate_limit();
		}

		if (!$hardening->lock_process($keyword)) {
			return new WP_Error('locked', 'Process already running');
		}

		$hardening->memory_guard();

		$keyword   = sanitize_text_field($keyword);
		$secondary = sanitize_text_field($secondary);

		$prompt = "Write SEO optimized article about {$keyword}.
		Secondary keywords: {$secondary}.
		Length: {$length} words.
		Tone: {$tone}.
		Include headings and meta description.";

		$ai = new AI_Smart_Content_AI_Engine();
		$content = $ai->generate($prompt);

		if (is_wp_error($content)) {
			$hardening->unlock_process($keyword);
			return $content;
		}

		if ($hardening->detect_duplicate($content)) {
			$content = (new AI_Smart_Content_Enhancer())->spin_content($content);
		}

		$content = $hardening->add_internal_links($content);

		$post_id = wp_insert_post([
			'post_title'   => $keyword,
			'post_content' => $content,
			'post_status'  => 'draft',
			'post_type'    => 'post',
		]);

		$density = $hardening->analyze_density($content, $keyword);

		update_post_meta($post_id, '_keyword_density', $density);

		(new AI_Smart_Content_SEO_Builder())->apply($post_id, $keyword);

		$hardening->unlock_process($keyword);

		return $post_id;
	}

}
