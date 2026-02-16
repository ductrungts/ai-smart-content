<?php
if (!defined('ABSPATH')) exit;

global $wpdb;
$table = $wpdb->prefix . 'ai_category_queue';

$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';

$where = '';
if ($status_filter) {
    $where = $wpdb->prepare("WHERE status = %s", $status_filter);
}

$rows = $wpdb->get_results("SELECT * FROM $table $where ORDER BY id DESC LIMIT 100");

$total = $wpdb->get_var("SELECT COUNT(*) FROM $table");
$pending = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='pending'");
$processing = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='processing'");
$done = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='done'");
$failed = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status='failed'");
?>

<div class="wrap">
    <h1>Category Auto Queue</h1>

    <!-- CRON STATUS BOX -->
    <div class="ai-cron-box">
        <strong>Cron Status:</strong>
        <span id="ai-run-now">Loading...</span>
        <button id="ai-run-now" class="button button-primary" style="margin-left:15px;">
            🚀 Run Now
        </button>
    </div>

    <!-- STATS -->
    <div style="display:flex; gap:20px; margin:20px 0;">
        <div class="ai-stat">Total<br><strong><?php echo $total; ?></strong></div>
        <div class="ai-stat pending">Pending<br><strong><?php echo $pending; ?></strong></div>
        <div class="ai-stat processing">Processing<br><strong><?php echo $processing; ?></strong></div>
        <div class="ai-stat done">Done<br><strong><?php echo $done; ?></strong></div>
        <div class="ai-stat failed">Failed<br><strong><?php echo $failed; ?></strong></div>
    </div>

    <!-- TABLE -->
    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Category</th>
                <th>Status</th>
                <th>Retry</th>
                <th>Scheduled</th>
                <th>Countdown</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($rows): ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo esc_html($row->id); ?></td>

                    <td>
                        <?php 
                        $cat = get_term($row->category_id, 'category');
                        echo $cat ? esc_html($cat->name) : '-';
                        ?>
                    </td>

                    <td>
                        <span class="status-<?php echo esc_attr($row->status); ?>">
                            <?php echo esc_html($row->status); ?>
                        </span>
                    </td>

                    <td><?php echo intval($row->retry_count); ?></td>

                    <td><?php echo esc_html($row->scheduled_date); ?></td>

                    <td>
                        <?php
                        if (!empty($row->scheduled_date)) {
                            $scheduled_ts = strtotime($row->scheduled_date);
                            $diff = $scheduled_ts - current_time('timestamp');
                            echo $diff > 0 
                                ? '<span class="ai-countdown" data-time="'.$scheduled_ts.'"></span>' 
                                : '<span style="color:green;">Ready</span>';
                        } else {
                            echo '-';
                        }
                        ?>
                    </td>

                    <td><?php echo esc_html($row->created_at); ?></td>

                    <td>
                        <?php if ($row->status === 'failed'): ?>
                            <a href="<?php echo wp_nonce_url(
                                admin_url('admin-post.php?action=ai_retry_category&id='.$row->id),
                                'ai_retry_category'
                            ); ?>" class="button">Retry</a>
                        <?php endif; ?>

                        <a href="<?php echo wp_nonce_url(
                            admin_url('admin-post.php?action=ai_delete_category&id='.$row->id),
                            'ai_delete_category'
                        ); ?>" class="button button-link-delete">Delete</a>
                    </td>

                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8">No data.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.ai-stat {
    background:#fff;
    padding:15px;
    border:1px solid #ddd;
    border-radius:6px;
    text-align:center;
    min-width:100px;
}
.status-pending { color:orange; font-weight:bold; }
.status-processing { color:#0073aa; font-weight:bold; }
.status-done { color:green; font-weight:bold; }
.status-failed { color:red; font-weight:bold; }

.ai-cron-box {
    background:#fff;
    padding:15px;
    border:1px solid #ddd;
    margin-top:20px;
}
</style>

<script>
jQuery(document).ready(function($){

	$('#ai-run-now').on('click', function(){

		let btn = $(this);
		btn.text('Running...').prop('disabled', true);

		$.post(ajaxurl, {
			action: 'ai_run_category_now',
			nonce: AI_WRITER_EDITOR.nonce
		}, function(res){
			location.reload();
		});

	});

    // Countdown per job
    function updateCountdown() {
        $('.ai-countdown').each(function(){

            let scheduled = parseInt($(this).data('time'));
            let now = Math.floor(Date.now() / 1000);
            let diff = scheduled - now;

            if (diff <= 0) {
                $(this).html('<span style="color:green;">Ready</span>');
                return;
            }

            let minutes = Math.floor(diff / 60);
            let seconds = diff % 60;

            $(this).text(minutes + "m " + seconds + "s");
        });
    }

    setInterval(updateCountdown, 1000);
    updateCountdown();


    // Run Now button
    $('#ai-run-now').on('click', function(){

        let btn = $(this);
        btn.text('Running...').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'ai_run_queue_now'
        }, function(res){
            location.reload();
        });
    });


    // Global cron countdown
    function loadNextCron(){

        $.post(ajaxurl, {
            action: 'ai_get_next_cron'
        }, function(res){

            if(!res.success) return;

            let next = parseInt(res.data.timestamp);
            let now  = parseInt(res.data.now);
            let diff = next - now;

            if (diff <= 0) {
                $('#ai-next-run').html("Running...");
                return;
            }

            let minutes = Math.floor(diff / 60);
            let seconds = diff % 60;

            $('#ai-next-run').html(
                "Next run in " + minutes + "m " + seconds + "s"
            );
        });
    }

    setInterval(loadNextCron, 1000);
    loadNextCron();

});
</script>
