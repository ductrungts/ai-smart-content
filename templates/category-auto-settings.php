<?php
if (!defined('ABSPATH')) exit;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('ai_category_auto_save')) {

    update_option('ai_category_auto_enable', isset($_POST['enable']) ? 1 : 0);
    update_option('ai_category_auto_category', intval($_POST['category']));
    update_option('ai_category_auto_per_day', intval($_POST['per_day']));
    update_option('ai_category_word_count', intval($_POST['word_count']));
    update_option('ai_category_image_count', intval($_POST['image_count']));
    update_option('ai_category_run_time', sanitize_text_field($_POST['run_time']));

    echo '<div class="updated"><p>Saved successfully.</p></div>';
}

$categories = get_categories(['hide_empty' => false]);
?>

<div class="wrap">
    <h1>Category Auto Writer</h1>

    <form method="post">
        <?php wp_nonce_field('ai_category_auto_save'); ?>

        <table class="form-table">

            <tr>
                <th>Enable Auto Writer</th>
                <td>
                    <input type="checkbox" name="enable" value="1"
                        <?php checked(get_option('ai_category_auto_enable'), 1); ?>>
                </td>
            </tr>

            <tr>
                <th>Select Category</th>
                <td>
                    <select name="category">
                        <option value="">-- Select --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat->term_id; ?>"
                                <?php selected(get_option('ai_category_auto_category'), $cat->term_id); ?>>
                                <?php echo esc_html($cat->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>

            <tr>
                <th>Posts Per Day</th>
                <td>
                    <input type="number" min="1" max="20"
                        name="per_day"
                        value="<?php echo esc_attr(get_option('ai_category_auto_per_day', 1)); ?>">
                </td>
            </tr>

            <tr>
                <th>Word Count</th>
                <td>
                    <input type="number" min="500" step="100"
                        name="word_count"
                        value="<?php echo esc_attr(get_option('ai_category_word_count', 1200)); ?>">
                </td>
            </tr>

            <tr>
                <th>Image Count</th>
                <td>
                    <input type="number" min="1" max="6"
                        name="image_count"
                        value="<?php echo esc_attr(get_option('ai_category_image_count', 3)); ?>">
                </td>
            </tr>

            <tr>
                <th>Run Time (HH:MM)</th>
                <td>
                    <input type="time"
                        name="run_time"
                        value="<?php echo esc_attr(get_option('ai_category_run_time', '03:00')); ?>">
                    <p class="description">Giờ chạy mỗi ngày.</p>
                </td>
            </tr>

        </table>

        <?php submit_button('Save Configuration'); ?>

    </form>

    <hr>

    <h2>Manual Actions</h2>

    <form method="post">
        <?php wp_nonce_field('ai_category_force_run'); ?>
        <input type="hidden" name="force_run" value="1">
        <?php submit_button('Run Now (Test)', 'secondary'); ?>
    </form>
</div>
