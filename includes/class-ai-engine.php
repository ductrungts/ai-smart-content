<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class AI_Smart_Content_AI_Engine {

    private $api_key;
    private $model;
    private $temperature;
    private $max_tokens;

   public function __construct() {

    $this->api_key = get_option('ai_smart_content_api_key');

    $model = get_option('ai_smart_content_model');
    $this->model = !empty($model) ? sanitize_text_field($model) : 'gpt-4o-mini';

    $temp = get_option('ai_smart_content_temp');
    $this->temperature = ($temp !== false && $temp !== '') ? floatval($temp) : 0.7;

    $tokens = get_option('ai_smart_content_tokens');

    if ($tokens !== false && $tokens !== '' && intval($tokens) > 0) {
        $this->max_tokens = intval($tokens);
    } else {
        $this->max_tokens = 1200;
    }
}



    public function generate($prompt) {

    $prompt = sanitize_text_field($prompt);
	if (empty($this->model)) {
		$this->model = 'gpt-4o-mini';
	}
	if ($this->max_tokens < 1) {
    $this->max_tokens = 1200;
	}


    $body = [
        'model' => $this->model,
        'messages' => [
            ['role' => 'user', 'content' => $prompt]
        ],
        'temperature' => $this->temperature,
        'max_tokens' => $this->max_tokens,
    ];

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
        'headers' => [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $this->api_key,
        ],
        'body'    => wp_json_encode($body),
        'timeout' => 60,
    ]);

    if ( is_wp_error($response) ) {
        return new WP_Error('ai_error', $response->get_error_message());
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $raw_body    = wp_remote_retrieve_body($response);

    if ($status_code !== 200) {
        return new WP_Error('ai_error', 'API HTTP Error: ' . $raw_body);
    }

    $data = json_decode($raw_body, true);

    if ( isset($data['error']) ) {
        return new WP_Error('ai_error', $data['error']['message']);
    }

    if ( ! isset($data['choices'][0]['message']['content']) ) {
        return new WP_Error('ai_error', 'Unexpected API structure: ' . $raw_body);
    }

    return wp_kses_post($data['choices'][0]['message']['content']);
}


}
