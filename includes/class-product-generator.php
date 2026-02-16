<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_Product_Generator {

    public function generate($keyword) {

        if ( ! class_exists('WooCommerce') ) {
            return new WP_Error('woo_missing', 'WooCommerce not active');
        }

        $keyword = sanitize_text_field($keyword);

        $prompt = "Create SEO optimized WooCommerce product description for {$keyword}.
        Include short description, long description, features, attributes and price.";

        $ai = new AI_Smart_Content_AI_Engine();
        $content = $ai->generate($prompt);

        if ( is_wp_error($content) ) {
            return $content;
        }

        $product_id = wp_insert_post([
            'post_title'   => $keyword,
            'post_content' => $content,
            'post_status'  => 'draft',
            'post_type'    => 'product',
        ]);

        if ($product_id) {

            update_post_meta($product_id, '_regular_price', 99);
            update_post_meta($product_id, '_price', 99);
            update_post_meta($product_id, '_stock_status', 'instock');

            (new AI_Smart_Content_SEO_Builder())->apply($product_id, $keyword);
        }

        return $product_id;
    }
}
