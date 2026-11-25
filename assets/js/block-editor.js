/* WebQuick SEO - Block Editor sidebar. Plain JS (no build step). */
(function (wp, $) {
	'use strict';

	var C = window.ULTSEO_BE || {};
	var I = C.i18n || {};

	if (!wp || !wp.plugins || !wp.element || !wp.components || !wp.data) { return; }

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var comp = wp.components;
	var Sidebar = (wp.editor && wp.editor.PluginSidebar) || (wp.editPost && wp.editPost.PluginSidebar);
	var MoreItem = (wp.editor && wp.editor.PluginSidebarMoreMenuItem) || (wp.editPost && wp.editPost.PluginSidebarMoreMenuItem);
	if (!Sidebar || !MoreItem) { return; }

	/* Meta key <-> classic box field. Everything here exists in the box, and is kept in sync with it. */
	var FIELDS = {
		keyphrase: '_ultseo_keyphrase',
		title: '_ultseo_title',
		description: '_ultseo_description',
		canonical: '_ultseo_canonical',
		noindex: '_ultseo_noindex',
		nofollow: '_ultseo_nofollow',
		og_title: '_ultseo_og_title',
		og_description: '_ultseo_og_description',
		og_image: '_ultseo_og_image'
	};
	var FLAGS = { noindex: true, nofollow: true };

	function editor() { return wp.data.select('core/editor'); }

	function fill(tpl, title) {
		var map = { '{post_title}': title, '{site_title}': C.siteTitle, '{tagline}': C.tagline, '{sep}': C.sep, '{year}': String(new Date().getFullYear()) };
		var out = String(tpl || '');
		Object.keys(map).forEach(function (k) { out = out.split(k).join(map[k] || ''); });
		return out.replace(/\{[a-z_]+\}/g, '').replace(/\s+/g, ' ').trim();
	}

	/* "47 used · 13 left" with a bar. Counts the text visitors will see (tags expanded, template if empty). */
	function Counter(props) {
		var raw = props.value || '';
		var text = raw ? fill(raw, props.postTitle) : fill(props.template, props.postTitle);
		var fromTemplate = !raw && text.length > 0;
		var used = text.length;
		var left = props.max - used;
		var label = left >= 0
			? used + ' ' + I.used + ' · ' + left + ' ' + I.left
			: used + ' ' + I.used + ' · ' + Math.abs(left) + ' ' + I.over;
		if (fromTemplate) { label += ' (' + I.fromTemplate + ')'; }
		var cls = 'ultseo-be-count' + (left < 0 ? ' over' : (used > 0 && used < props.min ? ' short' : (used > 0 ? ' good' : '')));
		return el('div', { className: cls, 'aria-live': 'polite' },
			el('div', { className: 'ultseo-be-bar' }, el('span', { style: { width: Math.min(100, (used / props.max) * 100) + '%' } })),
			el('span', { className: 'ultseo-be-count-text' }, label)
		);
	}

	function Preview(props) {
		var title = props.title ? fill(props.title, props.postTitle) : fill(C.titleTpl, props.postTitle);
		var desc = props.desc ? fill(props.desc, props.postTitle) : fill(C.descTpl, props.postTitle);
		return el('div', { className: 'ultseo-be-serp' },
			el('div', { className: 'ultseo-be-serp-url' }, (C.home || '').replace(/^https?:\/\//, '') + (props.slug ? props.slug + '/' : '')),
			el('div', { className: 'ultseo-be-serp-title' }, title || props.postTitle),
			el('div', { className: 'ultseo-be-serp-desc' }, desc)
		);
	}

	function SeoSidebar() {
		var data = useSelect(function (select) {
			var ed = select('core/editor');
			return {
				meta: ed.getEditedPostAttribute('meta'),
				postTitle: ed.getEditedPostAttribute('title') || '',
				slug: ed.getEditedPostAttribute('slug') || ''
			};
		}, []);
		var dispatch = useDispatch('core/editor');
		var meta = data.meta;

		function set(key, value) {
			var o = {};
			o[key] = value;
			dispatch.editPost({ meta: o });
		}
		function text(label, name, extra) {
			return el(comp.TextControl, Object.assign({
				label: label,
				value: (meta && meta[FIELDS[name]]) || '',
				onChange: function (v) { set(FIELDS[name], v); },
				__nextHasNoMarginBottom: true
			}, extra || {}));
		}
		function area(label, name) {
			return el(comp.TextareaControl, {
				label: label,
				rows: name === 'description' ? 4 : 3,
				value: (meta && meta[FIELDS[name]]) || '',
				onChange: function (v) { set(FIELDS[name], v); },
				__nextHasNoMarginBottom: true
			});
		}
		function toggle(label, name) {
			return el(comp.ToggleControl, {
				label: label,
				checked: !!(meta && meta[FIELDS[name]]),
				onChange: function (v) { set(FIELDS[name], v ? '1' : ''); },
				__nextHasNoMarginBottom: true
			});
		}

		var body;
		if (!meta) {
			body = el(comp.PanelBody, { initialOpen: true }, el('p', null, I.noMeta));
		} else {
			body = el(Fragment, null,
				el(comp.PanelBody, { title: I.search, initialOpen: true },
					el(Preview, { title: meta[FIELDS.title], desc: meta[FIELDS.description], postTitle: data.postTitle, slug: data.slug }),
					text(I.keyphrase, 'keyphrase'),
					text(I.title, 'title'),
					el(Counter, { value: meta[FIELDS.title], template: C.titleTpl, postTitle: data.postTitle, min: 30, max: 60 }),
					area(I.description, 'description'),
					el(Counter, { value: meta[FIELDS.description], template: C.descTpl, postTitle: data.postTitle, min: 70, max: 160 })
				),
				el(comp.PanelBody, { title: I.robots, initialOpen: false },
					toggle(I.noindex, 'noindex'),
					toggle(I.nofollow, 'nofollow'),
					text(I.canonical, 'canonical', { help: I.canonicalHelp, type: 'url' })
				),
				el(comp.PanelBody, { title: I.social, initialOpen: false },
					text(I.socialTitle, 'og_title'),
					area(I.socialDesc, 'og_description'),
					text(I.socialImage, 'og_image', { type: 'url' }),
					wp.blockEditor && wp.blockEditor.MediaUpload ? el(wp.blockEditor.MediaUpload, {
						allowedTypes: ['image'],
						onSelect: function (m) { set(FIELDS.og_image, m.url); },
						render: function (o) { return el(comp.Button, { variant: 'secondary', onClick: o.open }, I.selectImage); }
					}) : null
				),
				el('p', { className: 'ultseo-be-help' }, I.moreHelp)
			);
		}

		return el(Fragment, null,
			el(MoreItem, { target: 'ultseo-sidebar', icon: icon }, I.panel),
			el(Sidebar, { name: 'ultseo-sidebar', title: I.panel, icon: icon, className: 'ultseo-be-sidebar' }, body)
		);
	}

	var icon = el('svg', { width: 24, height: 24, viewBox: '0 0 20 20', xmlns: 'http://www.w3.org/2000/svg', 'aria-hidden': 'true', focusable: 'false' },
		el('path', { d: 'M8.5 1.5a7 7 0 1 0 4.2 12.6l4.1 4.1 1.4-1.4-4.1-4.1A7 7 0 0 0 8.5 1.5zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zM5.9 8.6h1.5v3H5.9zm2.4-1.6h1.5v4.6H8.3zm2.4-1.4h1.5v6h-1.5z' }));

	wp.plugins.registerPlugin('ultseo', { render: SeoSidebar, icon: icon });

	/* ------------------------------------------------------------------
	   Two-way sync with the classic "WebQuick SEO" box below the content.
	   Without this, the box would re-save its own (older) values after the
	   editor saves, wiping out sidebar edits.
	   ------------------------------------------------------------------ */
	if (!$) { return; }

	function domField(name) {
		return FLAGS[name] ? $('input[name="ultseo[' + name + ']"]') : $('#ultseo_' + name);
	}
	function domValue(name) {
		var $f = domField(name);
		if (!$f.length) { return null; }
		return FLAGS[name] ? ($f.is(':checked') ? '1' : '') : String($f.val() || '');
	}

	/* Box -> editor store. */
	$(document).on('input change', '.ultseo-mb input, .ultseo-mb textarea', function () {
		var meta = editor().getEditedPostAttribute('meta');
		if (!meta) { return; }
		var changes = {};
		Object.keys(FIELDS).forEach(function (name) {
			var v = domValue(name);
			if (v !== null && v !== String(meta[FIELDS[name]] || '')) { changes[FIELDS[name]] = v; }
		});
		if (Object.keys(changes).length) { wp.data.dispatch('core/editor').editPost({ meta: changes }); }
	});

	/* Editor store -> box. */
	var last = '';
	wp.data.subscribe(function () {
		var ed = editor();
		if (!ed || !ed.getEditedPostAttribute) { return; }
		// DATA SAFETY: never copy "nothing" into the box. Wait until the post has loaded, and only
		// copy fields the editor actually has a value for. Otherwise an unloaded or partial meta
		// object would blank the box, and the box would then save those blanks over real data.
		if (typeof ed.getCurrentPostId === 'function' && !ed.getCurrentPostId()) { return; }
		var meta = ed.getEditedPostAttribute('meta');
		if (!meta || typeof meta !== 'object') { return; }
		var sig = Object.keys(FIELDS).map(function (n) { return typeof meta[FIELDS[n]] === 'string' ? meta[FIELDS[n]] : '\u0002'; }).join('\u0001');
		if (sig === last) { return; }
		last = sig;
		Object.keys(FIELDS).forEach(function (name) {
			var $f = domField(name);
			if (!$f.length || typeof meta[FIELDS[name]] !== 'string') { return; }
			var v = meta[FIELDS[name]];
			if (domValue(name) === v || $f.is(':focus')) { return; }
			if (FLAGS[name]) { $f.prop('checked', v === '1'); } else { $f.val(v); }
			$f.trigger('input');
		});
	});
})(window.wp, window.jQuery);
