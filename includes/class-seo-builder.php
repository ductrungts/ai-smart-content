<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_SEO_Builder {

    public function apply($post_id, $keyword) {

        if ( defined('RANK_MATH_VERSION') ) {
            update_post_meta($post_id, 'rank_math_focus_keyword', $keyword);
        }

        if ( defined('WPSEO_VERSION') ) {
            update_post_meta($post_id, '_yoast_wpseo_focuskw', $keyword);
        }

        update_post_meta($post_id, '_ai_generated', 1);
    }
}
