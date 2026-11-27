/* WebQuick SEO - live "used / left" counters for the SEO title and description in the Elementor editor.
   Elementor builds its panel controls on demand, so a MutationObserver attaches a counter whenever the
   title or description field appears. */
(function ($) {
	'use strict';

	var C = window.ULTSEO_EL || {};
	var I = C.i18n || {};
	var TARGETS = {
		ultseo_title: { min: 30, max: 60, tpl: 'titleTpl' },
		ultseo_description: { min: 70, max: 160, tpl: 'descTpl' }
	};

	function postTitle() {
		try {
			var model = window.elementor && elementor.settings && elementor.settings.page && elementor.settings.page.model;
			var t = model && model.get && model.get('post_title');
			if (t) { return String(t); }
		} catch (e) { /* fall back to the title the page loaded with */ }
		return C.postTitle || '';
	}

	function fill(tpl) {
		var map = { '{post_title}': postTitle(), '{site_title}': C.siteTitle, '{tagline}': C.tagline, '{sep}': C.sep, '{year}': String(new Date().getFullYear()) };
		var out = String(tpl || '');
		Object.keys(map).forEach(function (k) { out = out.split(k).join(map[k] || ''); });
		return out.replace(/\{[a-z_]+\}/g, '').replace(/\s+/g, ' ').trim();
	}

	function update($input) {
		var cfg = TARGETS[$input.attr('data-setting')];
		var $counter = $input.closest('.elementor-control').find('.ultseo-el-count');
		if (!cfg || !$counter.length) { return; }

		var raw = String($input.val() || '');
		var fromTemplate = false;
		var text;
		if (raw) {
			text = fill(raw);
		} else {
			text = fill(C[cfg.tpl]);
			fromTemplate = text.length > 0;
		}
		var used = text.length;
		var left = cfg.max - used;
		var label = left >= 0
			? used + ' ' + (I.used || 'used') + ' · ' + left + ' ' + (I.left || 'left')
			: used + ' ' + (I.used || 'used') + ' · ' + Math.abs(left) + ' ' + (I.over || 'over');
		if (fromTemplate) { label += ' (' + (I.fromTemplate || 'from template') + ')'; }

		$counter.removeClass('good short over');
		if (left < 0) { $counter.addClass('over'); } else if (used > 0 && used < cfg.min) { $counter.addClass('short'); } else if (used > 0) { $counter.addClass('good'); }
		$counter.find('.ultseo-el-text').text(label);
		$counter.find('.ultseo-el-bar span').css('width', Math.min(100, (used / cfg.max) * 100) + '%');
	}

	function attach(input) {
		var $input = $(input);
		var $control = $input.closest('.elementor-control');
		if (!TARGETS[$input.attr('data-setting')] || !$control.length) { return; }

		if (!$control.find('.ultseo-el-count').length) {
			var $counter = $('<div class="ultseo-el-count" aria-live="polite"><div class="ultseo-el-bar"><span></span></div><span class="ultseo-el-text"></span></div>');
			var $wrap = $control.find('.elementor-control-input-wrapper').last();
			if ($wrap.length) { $wrap.after($counter); } else { $control.append($counter); }
		}
		if (!$input.data('ultseoBound')) {
			$input.data('ultseoBound', true);
			$input.on('input keyup change', function () { update($input); });
		}
		update($input);
	}

	function scan() {
		$('[data-setting="ultseo_title"], [data-setting="ultseo_description"]').each(function () { attach(this); });
	}

	function refreshAll() {
		$('[data-setting="ultseo_title"], [data-setting="ultseo_description"]').each(function () { update($(this)); });
	}

	var queued = false;
	function schedule() {
		if (queued) { return; }
		queued = true;
		(window.requestAnimationFrame || window.setTimeout)(function () { queued = false; scan(); });
	}

	new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true });
	scan();

	/* The page title feeds {post_title}, so recount when Elementor's page settings change. */
	var tries = 0;
	var wait = setInterval(function () {
		tries++;
		try {
			var model = window.elementor && elementor.settings && elementor.settings.page && elementor.settings.page.model;
			if (model && model.on) { model.on('change', refreshAll); clearInterval(wait); }
		} catch (e) { /* keep waiting */ }
		if (tries > 60) { clearInterval(wait); }
	}, 1000);
})(window.jQuery);
