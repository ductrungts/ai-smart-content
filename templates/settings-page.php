<?php if (!defined('ABSPATH')) exit; ?>

<div class="wrap ai-settings-wrap">

<h1 class="wp-heading-inline">AI Smart Content Settings</h1>

<h2 class="nav-tab-wrapper ai-tabs">
    <a href="#core" class="nav-tab nav-tab-active">Core</a>
    <a href="#product" class="nav-tab">Product SEO</a>
    <a href="#news" class="nav-tab">News SEO</a>
    <a href="#advanced" class="nav-tab">Advanced</a>
</h2>

<form method="post" action="options.php">
<?php settings_fields('ai_settings'); ?>

<!-- ================= CORE ================= -->
<div class="ai-tab-content active" id="core">
<table class="form-table">

<tr>
<th>AI Role</th>
<td>
<textarea name="ai_core_prompt_role" rows="5" class="large-text"><?php
echo esc_textarea(get_option('ai_core_prompt_role',
'Bạn là chuyên gia SEO content Google và Ecommerce.
Viết nội dung tự nhiên, chuyên sâu, tối ưu chuyển đổi, không spam, không nhồi keyword.'));
?></textarea>
</td>
</tr>

<tr>
<th>Keyword Intelligence Rule</th>
<td>
<textarea name="ai_core_prompt_keyword_rule" rows="6" class="large-text"><?php
echo esc_textarea(get_option('ai_core_prompt_keyword_rule',
'Tự suy luận keyword chính từ tiêu đề.
Loại bỏ mã sản phẩm, số lượng, đơn vị.
Ưu tiên money keyword.
Tạo:
- Primary keyword
- Secondary keywords
- Long-tail keywords.'));
?></textarea>
</td>
</tr>

<tr>
<th>Brand Rule</th>
<td>
<textarea name="ai_core_prompt_brand_rule" rows="4" class="large-text"><?php
echo esc_textarea(get_option('ai_core_prompt_brand_rule',
'Không giữ hotline, website hoặc thương hiệu khác.
Chỉ sử dụng thương hiệu đã cấu hình trong hệ thống.'));
?></textarea>
</td>
</tr>

<tr>
<th>Output Format</th>
<td>
<textarea name="ai_core_prompt_output_rule" rows="4" class="large-text"><?php
echo esc_textarea(get_option('ai_core_prompt_output_rule',
'Trả về theo format:
Title:
Meta Description:
H1:
Content HTML hoàn chỉnh.'));
?></textarea>
</td>
</tr>

</table>
</div>

<!-- ================= PRODUCT ================= -->
<div class="ai-tab-content" id="product">
<table class="form-table">

<tr>
<th>Product Structure</th>
<td>
<textarea name="ai_product_prompt_structure" rows="8" class="large-text"><?php
echo esc_textarea(get_option('ai_product_prompt_structure',
'H2: Giới thiệu về {Primary Keyword}
H2: Đặc điểm nổi bật
H2: Công dụng và lợi ích
H2: Hướng dẫn sử dụng / trồng
H2: Vì sao nên chọn tại {Brand}
H2: Giá bán và cách đặt mua'));
?></textarea>
</td>
</tr>

<tr>
<th>Product SEO Logic</th>
<td>
<textarea name="ai_product_prompt_seo_logic" rows="6" class="large-text"><?php
echo esc_textarea(get_option('ai_product_prompt_seo_logic',
'Keyword chính phải xuất hiện:
- Title
- Meta
- H1
- H2 đầu tiên
- 100 chữ đầu tiên
Mật độ 1.2% – 1.8%.
Tập trung conversion.'));
?></textarea>
</td>
</tr>

<tr>
<th>Product Extra Rule</th>
<td>
<textarea name="ai_product_prompt_extra" rows="4" class="large-text"><?php
echo esc_textarea(get_option('ai_product_prompt_extra',
'Có CTA nhẹ ở cuối bài.
Không viết quá học thuật.'));
?></textarea>
</td>
</tr>

</table>
</div>

<!-- ================= NEWS ================= -->
<div class="ai-tab-content" id="news">
<table class="form-table">

<tr>
<th>News Structure</th>
<td>
<textarea name="ai_news_prompt_structure" rows="8" class="large-text"><?php
echo esc_textarea(get_option('ai_news_prompt_structure',
'H2: {Primary Keyword} là gì?
H2: Đặc điểm và giá trị
H2: Cách sử dụng
H2: Lưu ý quan trọng
H2: Câu hỏi thường gặp (FAQ)'));
?></textarea>
</td>
</tr>

<tr>
<th>News SEO Logic</th>
<td>
<textarea name="ai_news_prompt_seo_logic" rows="6" class="large-text"><?php
echo esc_textarea(get_option('ai_news_prompt_seo_logic',
'Keyword chính xuất hiện:
- Title
- Meta
- H1
- H2 đầu tiên
- 100 chữ đầu tiên
Mật độ 1.2% – 1.5%.
Ưu tiên long-tail trong FAQ.'));
?></textarea>
</td>
</tr>

<tr>
<th>News Extra Rule</th>
<td>
<textarea name="ai_news_prompt_extra" rows="4" class="large-text"><?php
echo esc_textarea(get_option('ai_news_prompt_extra',
'Viết mang tính cung cấp kiến thức.
Không tập trung bán hàng.'));
?></textarea>
</td>
</tr>

</table>
</div>

<!-- ================= ADVANCED ================= -->
<div class="ai-tab-content" id="advanced">
<table class="form-table">

<tr>
<th>OpenAI API Key</th>
<td>
<input type="text"
name="ai_smart_content_api_key"
value="<?php echo esc_attr(get_option('ai_smart_content_api_key')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Model</th>
<td>
<input type="text"
name="ai_smart_content_model"
value="<?php echo esc_attr(get_option('ai_smart_content_model','gpt-4o-mini')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Max Tokens</th>
<td>
<input type="number"
min="500"
step="100"
name="ai_smart_content_tokens"
value="<?php echo esc_attr(get_option('ai_smart_content_tokens',1200)); ?>">
</td>
</tr>

<tr>
<th>Unsplash API Key</th>
<td>
<input type="text"
name="ai_unsplash_key"
value="<?php echo esc_attr(get_option('ai_unsplash_key')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>SerpAPI Key</th>
<td>
<input type="text"
name="ai_serpapi_key"
value="<?php echo esc_attr(get_option('ai_serpapi_key')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Allowed Domain</th>
<td>
<input type="text"
name="ai_allowed_domain"
value="<?php echo esc_attr(get_option('ai_allowed_domain','example.com')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Company Name</th>
<td>
<input type="text"
name="ai_company_name"
value="<?php echo esc_attr(get_option('ai_company_name','Your Brand')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Hotline</th>
<td>
<input type="text"
name="ai_company_hotline"
value="<?php echo esc_attr(get_option('ai_company_hotline','0123 456 789')); ?>"
class="regular-text">
</td>
</tr>

<tr>
<th>Enable SEO AI</th>
<td>
<input type="checkbox"
name="ai_seo_enabled"
value="1"
<?php checked(get_option('ai_seo_enabled'),1); ?>>
</td>
</tr>

<tr>
<th>Enable Auto Internal Link</th>
<td>
<input type="checkbox"
name="ai_auto_internal"
value="1"
<?php checked(get_option('ai_auto_internal'),1); ?>>
</td>
</tr>

<tr>
<th>Enable FAQ Schema</th>
<td>
<input type="checkbox"
name="ai_auto_faq"
value="1"
<?php checked(get_option('ai_auto_faq'),1); ?>>
</td>
</tr>

</table>
</div>

<?php submit_button(); ?>

</form>
</div>
