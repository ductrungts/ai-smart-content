jQuery(document).ready(function($){

    $('#ai-generate').on('click', function(){

        let keyword = $('#ai-keyword').val();
        $('#ai-result').html('Generating...');

        $.post(AI_WRITER.ajax_url, {
            action: 'ai_generate',
            keyword: keyword,
            _ajax_nonce: AI_WRITER.nonce
        }, function(res){

            if(res.success){
                $('#ai-result').html('Created Post ID: ' + res.data.post_id);
            } else {
                $('#ai-result').html(res.data);
            }
        });
    });

    $('#ai-bulk').on('click', function(){

        let keywords = $('#ai-bulk-keywords').val();
        $('#ai-result').html('Queueing...');

        $.post(AI_WRITER.ajax_url, {
            action: 'ai_bulk_queue',
            keywords: keywords,
            _ajax_nonce: AI_WRITER.nonce
        }, function(res){

            $('#ai-result').html(res.data);
        });
    });
	
	$('#ai-bulk-now-btn').on('click', function(){

		let keywords = $('#ai-bulk-now').val();

		$('#ai-result').html('Generating 50 posts...');

		$.post(AI_WRITER.ajax_url, {
			action: 'ai_bulk_now',
			keywords: keywords,
			_ajax_nonce: AI_WRITER.nonce
		}, function(res){

			if(res.success){
				$('#ai-result').html('Created Posts: ' + res.data.join(', '));
			} else {
				$('#ai-result').html(res.data);
			}
		});
	});

	$('#ai-rewrite-btn').on('click', function(){

		let id = $('#ai-rewrite-id').val();

		$.post(AI_WRITER.ajax_url, {
			action: 'ai_rewrite_post',
			post_id: id,
			_ajax_nonce: AI_WRITER.nonce
		}, function(res){

			$('#ai-result').html(res.success ? 'Rewritten!' : res.data);
		});
	});


});

jQuery(document).ready(function($){

    $(document).on('click', '#ai-write-new', function(){

        let postID = $(this).data('post');

        $('#ai-editor-result').html('Đang viết mới...');

        $.post(AI_WRITER_EDITOR.ajax_url, {
            action: 'ai_write_new',
            post_id: postID,
            nonce: AI_WRITER_EDITOR.nonce
        }, function(res){

            if(res.success){
                $('#ai-editor-result').html('Hoàn tất! Reload trang...');
                location.reload();
            } else {
                $('#ai-editor-result').html(res.data);
            }
        });
    });

    $(document).on('click', '#ai-rewrite-upgrade', function(){

        let postID = $(this).data('post');

        $('#ai-editor-result').html('Đang nâng cấp...');

        $.post(AI_WRITER_EDITOR.ajax_url, {
            action: 'ai_rewrite_upgrade',
            post_id: postID,
            nonce: AI_WRITER_EDITOR.nonce
        }, function(res){

            if(res.success){
                $('#ai-editor-result').html('Đã nâng cấp! Reload trang...');
                location.reload();
            } else {
                $('#ai-editor-result').html(res.data);
            }
        });
    });
	
	function loadQueueRealtime() {

		if (typeof AI_WRITER_EDITOR === 'undefined') return;

		jQuery.post(AI_WRITER_EDITOR.ajax_url, {
			action: 'ai_get_queue_status'
		}, function(res){

			if(!res.success) return;

			let tbody = jQuery('#ai-rewrite-table tbody');
			tbody.empty();

			res.data.forEach(function(row){

				let progressBar = `
					<div style="background:#f1f1f1;width:100%;height:20px;border-radius:3px;">
						<div style="background:#0073aa;height:20px;width:${row.progress}%;color:#fff;text-align:center;font-size:12px;">
							${row.progress}%
						</div>
					</div>
				`;
				

				tbody.append(`
					<tr>
						<td>${row.id}</td>
						<td>${row.post_html}</td>
						<td>${row.status}</td>
						<td>${progressBar}</td>
						<td>${row.retry_count}</td>
						<td>${row.fail_reason ?? ''}</td>
						<td>${row.updated_at ?? ''}</td>
						<td></td>
					</tr>
				`);
			});

		});
	}

	// Refresh mỗi 5 giây
	setInterval(loadQueueRealtime, 5000);

	function loadQueueStats() {

		if (typeof AI_WRITER_EDITOR === 'undefined') return;

		jQuery.post(AI_WRITER_EDITOR.ajax_url, {
			action: 'ai_get_queue_stats'
		}, function(res){

			if(!res.success) return;

			let s = res.data;

			let html = `
				<div class="ai-stat-card">Total<br><strong>${s.total}</strong></div>
				<div class="ai-stat-card pending">Pending<br><strong>${s.pending}</strong></div>
				<div class="ai-stat-card processing">Processing<br><strong>${s.processing}</strong></div>
				<div class="ai-stat-card retry">Retry<br><strong>${s.retry_waiting}</strong></div>
				<div class="ai-stat-card done">Done<br><strong>${s.done}</strong></div>
				<div class="ai-stat-card failed">Failed<br><strong>${s.failed}</strong></div>
				<div class="ai-stat-card rate">Success %<br><strong>${s.success_rate}%</strong></div>
			`;

			jQuery('#ai-queue-stats').html(html);
		});
	}

	// load ngay khi vào trang
	jQuery(document).ready(function(){
		loadQueueStats();
		setInterval(loadQueueStats, 5000);
	});

});

jQuery(document).ready(function($){

    $('.ai-tabs a').on('click', function(e){
        e.preventDefault();

        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');

        $('.ai-tab-content').removeClass('active');
        $($(this).attr('href')).addClass('active');
    });

});