/**
 * Scripts del admin (Academia Idiomas Manager).
 */
(function ($) {
	'use strict';
	$(function () {
		$('.aim-wrap .notice.is-dismissible').on('click', '.notice-dismiss', function () {
			$(this).parent('.notice').fadeOut();
		});

		var params = new URLSearchParams(window.location.search);
		if (params.get('aim_section') === 'bulk') {
			var el = document.getElementById('aim-bulk-franjas');
			if (el) {
				el.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		}

		$('#aim-horarios-add-row').on('click', function () {
			var $tbody = $('#aim-bulk-horarios-table tbody');
			var $first = $tbody.find('tr.aim-bulk-row').first();
			if (!$first.length) {
				return;
			}
			$tbody.append($first.clone());
			$tbody.find('tr:last input').val('');
			$tbody.find('tr:last select').prop('selectedIndex', 0);
		});
	});
})(jQuery);
