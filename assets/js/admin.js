/* WebQuick SEO - settings screen helpers. */
(function ($) {
	'use strict';

	$(document).on('click', '.ultseo-pick-image', function (e) {
		e.preventDefault();
		var $field = $(this).closest('.ultseo-image-field');
		var $input = $field.find('input[type="url"]');
		var frame = wp.media({
			title: window.ULTSEO_ADMIN ? ULTSEO_ADMIN.selectImage : 'Select image',
			button: { text: window.ULTSEO_ADMIN ? ULTSEO_ADMIN.useImage : 'Use this image' },
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			$input.val(att.url).trigger('change');
			var $img = $field.find('.ultseo-image-preview');
			if (!$img.length) {
				$img = $('<img class="ultseo-image-preview" alt="" />').appendTo($field);
			}
			$img.attr('src', att.url);
		});
		frame.open();
	});

	$(document).on('click', '.ultseo-delete', function (e) {
		if (!window.confirm(window.ULTSEO_ADMIN ? ULTSEO_ADMIN.confirmDelete : 'Delete this redirect?')) {
			e.preventDefault();
		}
	});
})(jQuery);
