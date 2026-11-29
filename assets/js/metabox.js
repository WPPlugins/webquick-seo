/* WebQuick SEO - editor meta box: tabs, SERP preview, on-page analysis, link suggestions. */
(function ($) {
	'use strict';

	var C = window.ULTSEO_MB || {};
	var I = C.i18n || {};
	var __ = (window.wp && wp.i18n) ? wp.i18n.__ : function (t) { return t; };
	var sprintf = (window.wp && wp.i18n) ? wp.i18n.sprintf : function (t) { return t; };
	var $box = $('.ultseo-mb');
	if (!$box.length) { return; }

	/* ---------- Tabs ---------- */
	$box.on('click', '.ultseo-mb-tab', function () {
		var tab = $(this).data('tab');
		$box.find('.ultseo-mb-tab').removeClass('active');
		$(this).addClass('active');
		$box.find('.ultseo-mb-panel').removeClass('active').filter('[data-panel="' + tab + '"]').addClass('active');
	});

	/* ---------- Schema type -> fields ---------- */
	function syncSchema() {
		var t = $('#ultseo_schema_type').val();
		$box.find('.ultseo-schema-fields').each(function () {
			$(this).prop('hidden', $(this).data('type') !== t);
		});
	}
	$('#ultseo_schema_type').on('change', syncSchema);
	syncSchema();

	/* ---------- Image picker ---------- */
	$box.on('click', '.ultseo-pick-image', function (e) {
		e.preventDefault();
		var $input = $(this).siblings('input');
		var frame = wp.media({ title: I.select || __('Select image', 'webquick-seo'), multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			$input.val(frame.state().get('selection').first().toJSON().url);
		});
		frame.open();
	});

	/* ---------- Helpers ---------- */
	function editorState() {
		var title = '', content = '', slug = '';
		if (window.wp && wp.data && wp.data.select && wp.data.select('core/editor')) {
			var ed = wp.data.select('core/editor');
			title = ed.getEditedPostAttribute('title') || '';
			content = ed.getEditedPostAttribute('content') || '';
			slug = ed.getEditedPostAttribute('slug') || '';
		} else {
			title = $('#title').val() || '';
			content = $('#content').val() || '';
			slug = $('#post_name').val() || '';
		}
		return { title: title, content: content, slug: slug };
	}

	function textOf(html) {
		var d = document.createElement('div');
		d.innerHTML = String(html || '').replace(/<!--[\s\S]*?-->/g, ' ').replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ');
		return (d.textContent || '').replace(/\s+/g, ' ').trim();
	}

	function words(text) {
		var m = text.match(/[\p{L}\p{N}'’-]+/gu);
		return m ? m : [];
	}

	function sentences(text) {
		return text.split(/(?<=[.!?])\s+/).filter(function (s) { return s.trim().length > 0; });
	}

	function fill(tpl, st) {
		var map = { '{post_title}': st.title, '{site_title}': C.siteTitle, '{tagline}': C.tagline, '{sep}': C.sep, '{year}': String(new Date().getFullYear()) };
		var out = String(tpl || '');
		Object.keys(map).forEach(function (k) { out = out.split(k).join(map[k] || ''); });
		return out.replace(/\{[a-z_]+\}/g, '').replace(/\s+/g, ' ').trim();
	}

	/* Live "used / left" counter. Counts what visitors will actually see: smart tags are
	   expanded, and an empty field falls back to the template from WebQuick SEO settings. */
	function count($el) {
		var id = $el.data('for');
		var max = parseInt($el.data('max'), 10);
		var min = parseInt($el.data('min'), 10) || 0;
		var raw = $('#' + id).val() || '';
		var st = editorState();
		var fromTemplate = false;
		var text;
		if (raw) {
			text = fill(raw, st);
		} else {
			text = fill(id === 'ultseo_title' ? C.titleTpl : C.descTpl, st);
			fromTemplate = text.length > 0;
		}
		var used = text.length;
		var left = max - used;
		var label = left >= 0
			? used + ' ' + (I.used || 'used') + ' · ' + left + ' ' + (I.left || 'left')
			: used + ' ' + (I.used || 'used') + ' · ' + Math.abs(left) + ' ' + (I.over || 'over');
		if (fromTemplate) { label += ' (' + (I.fromTemplate || 'from template') + ')'; }
		$el.text(label)
			.toggleClass('over', left < 0)
			.toggleClass('short', used > 0 && used < min)
			.toggleClass('good', used >= min && left >= 0 && used > 0);
	}

	function updateCounts() {
		$('.ultseo-count').each(function () { count($(this)); });
	}

	function check(list, level, text) { list.push({ level: level, text: text }); }

	function render($ul, list) {
		$ul.empty();
		list.forEach(function (c) {
			$('<li>').addClass(c.level).text(c.text).appendTo($ul);
		});
	}

	/* ---------- Analysis ---------- */
	function analyse() {
		var st = editorState();
		var title = $('#ultseo_title').val() || fill(C.titleTpl, st) || st.title;
		var desc = $('#ultseo_description').val() || '';
		var key = ($('#ultseo_keyphrase').val() || '').trim().toLowerCase();
		var text = textOf(st.content);
		var w = words(text);
		var lc = text.toLowerCase();

		/* SERP preview */
		var slug = st.slug || '';
		$('.ultseo-serp-url').text((C.home || '').replace(/^https?:\/\//, '') + (slug ? slug + '/' : ''));
		$('.ultseo-serp-title').text(fill(title, st) || st.title);
		$('.ultseo-serp-desc').text(desc || text.slice(0, 160));

		updateCounts();

		/* SEO checks */
		var seo = [];
		if (!key) {
			check(seo, 'ok', I.noKey);
		} else {
			var kw = key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
			var inTitle = fill(title, st).toLowerCase().indexOf(key) !== -1;
			check(seo, inTitle ? 'good' : 'bad', inTitle ? __('Keyphrase appears in the SEO title.', 'webquick-seo') : __('Keyphrase is missing from the SEO title.', 'webquick-seo'));
			var inDesc = desc.toLowerCase().indexOf(key) !== -1;
			check(seo, inDesc ? 'good' : 'bad', inDesc ? __('Keyphrase appears in the meta description.', 'webquick-seo') : __('Keyphrase is missing from the meta description.', 'webquick-seo'));
			var inSlug = slug.replace(/-/g, ' ').indexOf(key.replace(/-/g, ' ')) !== -1;
			check(seo, inSlug ? 'good' : 'ok', inSlug ? __('Keyphrase appears in the URL.', 'webquick-seo') : __('Keyphrase is not in the URL.', 'webquick-seo'));
			var first = lc.slice(0, Math.max(200, Math.floor(lc.length * 0.1)));
			var inIntro = first.indexOf(key) !== -1;
			check(seo, inIntro ? 'good' : 'bad', inIntro ? __('Keyphrase appears in the introduction.', 'webquick-seo') : __('Keyphrase is missing from the introduction.', 'webquick-seo'));
			var n = (lc.match(new RegExp(kw, 'g')) || []).length;
			var density = w.length ? (n * key.split(/\s+/).length / w.length) * 100 : 0;
			/* translators: 1: number of times, 2: density percentage */
			check(seo, density >= 0.5 && density <= 3 ? 'good' : 'ok', sprintf(__('Keyphrase used %1$s time(s) (density %2$s%%, aim for 0.5–3%%).', 'webquick-seo'), n, density.toFixed(1)));
			var heads = (st.content.match(/<h[2-4][^>]*>[\s\S]*?<\/h[2-4]>/gi) || []).join(' ').toLowerCase();
			check(seo, heads.indexOf(key) !== -1 ? 'good' : 'ok', heads.indexOf(key) !== -1 ? __('Keyphrase appears in a subheading.', 'webquick-seo') : __('Use the keyphrase in at least one subheading.', 'webquick-seo'));
			var alts = (st.content.match(/<img[^>]*alt=["'][^"']*["']/gi) || []).join(' ').toLowerCase();
			check(seo, alts.indexOf(key) !== -1 ? 'good' : 'ok', alts.indexOf(key) !== -1 ? __('Keyphrase appears in an image alt text.', 'webquick-seo') : __('Add the keyphrase to an image alt text.', 'webquick-seo'));
		}
		/* translators: %d: number of characters */
		check(seo, title.length >= 30 && title.length <= 60 ? 'good' : 'ok', sprintf(__('SEO title length: %d characters (aim for 30–60).', 'webquick-seo'), title.length));
		/* translators: %d: number of characters */
		check(seo, desc.length >= 70 && desc.length <= 160 ? 'good' : (desc.length ? 'ok' : 'bad'), desc.length ? sprintf(__('Meta description length: %d characters (aim for 70–160).', 'webquick-seo'), desc.length) : __('No meta description set.', 'webquick-seo'));
		/* translators: %d: number of words */
		check(seo, w.length >= 300 ? 'good' : (w.length >= 150 ? 'ok' : 'bad'), sprintf(__('Content length: %d words (300+ recommended).', 'webquick-seo'), w.length));
		var links = st.content.match(/<a\s[^>]*href=["'][^"']+["']/gi) || [];
		var internal = links.filter(function (l) { return /href=["'](\/|https?:\/\/[^"']*)/i.test(l) && (l.indexOf((C.home || '').replace(/\/$/, '')) !== -1 || /href=["']\//.test(l)); }).length;
		/* translators: %d: number of links */
		check(seo, internal ? 'good' : 'ok', internal ? sprintf(__('%d internal link(s) found.', 'webquick-seo'), internal) : __('Add at least one internal link.', 'webquick-seo'));
		check(seo, links.length - internal > 0 ? 'good' : 'ok', links.length - internal > 0 ? __('Outbound link(s) found.', 'webquick-seo') : __('Consider linking to a reputable external source.', 'webquick-seo'));
		render($('.ultseo-checks.seo'), seo);

		/* Readability checks */
		var rd = [];
		var sent = sentences(text);
		var avg = sent.length ? w.length / sent.length : 0;
		/* translators: %s: average number of words per sentence */
		check(rd, avg && avg <= 20 ? 'good' : 'ok', sprintf(__('Average sentence length: %s words (aim for 20 or fewer).', 'webquick-seo'), avg.toFixed(1)));
		var long = sent.filter(function (s) { return words(s).length > 25; }).length;
		var longPct = sent.length ? (long / sent.length) * 100 : 0;
		/* translators: %d: percentage of sentences */
		check(rd, longPct <= 25 ? 'good' : 'ok', sprintf(__('%d%% of sentences are longer than 25 words (keep under 25%%).', 'webquick-seo'), Math.round(longPct)));
		var paras = (st.content.match(/<p[\s>]/gi) || []).length || text.split(/\n{2,}/).length;
		var perPara = paras ? w.length / paras : 0;
		/* translators: %d: average words per paragraph */
		check(rd, perPara <= 150 ? 'good' : 'ok', sprintf(__('Paragraphs average %d words (under 150 is easier to read).', 'webquick-seo'), Math.round(perPara)));
		/* The transition-word and passive-voice checks use English word lists, so they only run on English sites. */
		if (C.english) {
			var trans = (lc.match(/\b(however|therefore|moreover|because|for example|in addition|finally|first|second|meanwhile|as a result|also|but|so)\b/g) || []).length;
			var transPct = sent.length ? Math.min(100, (trans / sent.length) * 100) : 0;
			/* translators: %d: percentage of sentences */
			check(rd, transPct >= 20 ? 'good' : 'ok', sprintf(__('Transition words in about %d%% of sentences (aim for 20%%+).', 'webquick-seo'), Math.round(transPct)));
		}
		var subs = (st.content.match(/<h[2-4]/gi) || []).length;
		check(rd, w.length < 300 || subs ? 'good' : 'ok', w.length < 300 || subs ? __('Subheadings in use.', 'webquick-seo') : __('Break long text up with subheadings.', 'webquick-seo'));
		if (C.english) {
			var passive = (lc.match(/\b(is|are|was|were|been|being|be)\s+\w+ed\b/g) || []).length;
			var passPct = sent.length ? (passive / sent.length) * 100 : 0;
			/* translators: %d: percentage of sentences */
			check(rd, passPct <= 10 ? 'good' : 'ok', sprintf(__('Passive voice in about %d%% of sentences (aim for 10%% or less).', 'webquick-seo'), Math.round(passPct)));
		}
		render($('.ultseo-checks.read'), rd);

		/* Headline score (simple heuristic, 0-100). The power-word bonus is English only. */
		var h = st.title || '';
		var hw = words(h);
		var score = 40;
		if (hw.length >= 6 && hw.length <= 12) { score += 20; }
		if (/\d/.test(h)) { score += 10; }
		if (C.english && /\b(how|why|what|best|guide|tips|ways|ultimate|complete|easy|free|new)\b/i.test(h)) { score += 15; }
		if (key && h.toLowerCase().indexOf(key) !== -1) { score += 15; }
		score = Math.min(100, score);
		$('.ultseo-headline').text((I.headline || __('Headline score', 'webquick-seo')) + ': ' + score + '/100');
	}

	var timer;
	function schedule() { clearTimeout(timer); timer = setTimeout(analyse, 400); }
	$box.on('input change', 'input, textarea, select', schedule);
	/* Counters update on every keystroke, without the analysis delay. */
	$box.on('input keyup change', '#ultseo_title, #ultseo_description', updateCounts);
	$('#title, #content').on('input', schedule);
	if (window.wp && wp.data && wp.data.subscribe && wp.data.select('core/editor')) {
		var last = '';
		wp.data.subscribe(function () {
			var ed = wp.data.select('core/editor');
			var sig = (ed.getEditedPostAttribute('title') || '') + '|' + (ed.getEditedPostAttribute('slug') || '') + '|' + (ed.getEditedPostAttribute('content') || '').length;
			if (sig !== last) { last = sig; schedule(); }
		});
	}
	analyse();

	/* ---------- Link suggestions ---------- */
	$box.on('click', '.ultseo-find-links', function () {
		var q = ($('#ultseo_keyphrase').val() || editorState().title || '').trim();
		var $ul = $('.ultseo-links').empty();
		if (q.length < 3 || !window.wp || !wp.apiFetch) { $('<li>').text(I.none).appendTo($ul); return; }
		wp.apiFetch({ path: '/ultseo/v1/link-suggestions?q=' + encodeURIComponent(q) + '&exclude=' + parseInt(C.postId || 0, 10) })
			.then(function (items) {
				if (!items.length) { $('<li>').text(I.none).appendTo($ul); return; }
				items.forEach(function (it) {
					var $li = $('<li>');
					$('<strong>').text(it.title).appendTo($li);
					$('<small>').text(' (' + it.type + ') ').appendTo($li);
					$('<button type="button" class="button button-small">').text(I.copy || __('Copy link', 'webquick-seo')).on('click', function () {
						var btn = $(this);
						var done = function () { btn.text(I.copied || __('Copied!', 'webquick-seo')); };
						if (navigator.clipboard) { navigator.clipboard.writeText(it.url).then(done); } else { window.prompt('', it.url); }
					}).appendTo($li);
					$ul.append($li);
				});
			})
			.catch(function () { $('<li>').text(I.none).appendTo($ul); });
	});
})(jQuery);
