/**
 * OpForce · Dashboard moderno
 *
 * Capa de experiencia de usuario sobre public/assets/scripts/chart.js/dashboard.js
 * sin modificar su lógica:
 *  - Activa el tema visual (.dm) y lo sincroniza con el modo nocturno.
 *  - Anima las cifras de las tarjetas (conteo progresivo).
 *  - Aplica un tema moderno a Chart.js (degradados, bordes redondeados, tooltips).
 *  - Reemplaza el mensaje de "sin datos" por un estado vacío más claro.
 *  - Agrega encabezado dinámico, atajos de período y botón "Actualizar".
 */

const body = document.body;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

body.classList.add('dm');

/* ------------------------------------------------------------------ */
/* Modo nocturno                                                       */
/* ------------------------------------------------------------------ */
function isDark() {
	const link = document.getElementById('darkColor');
	return !!link && !link.disabled;
}

function syncDark() {
	body.classList.toggle('dm-dark', isDark());
	refreshCharts();
}

syncDark();

const darkLink = document.getElementById('darkColor');
if (darkLink) {
	new MutationObserver(syncDark).observe(darkLink, { attributes: true, attributeFilter: ['disabled'] });
}
document.addEventListener('change', (e) => {
	if (e.target && e.target.id === 'darkModeToggle') setTimeout(syncDark, 60);
});

function cssVar(name) {
	return getComputedStyle(body).getPropertyValue(name).trim();
}

/* ------------------------------------------------------------------ */
/* Conteo animado de cifras                                            */
/* ------------------------------------------------------------------ */
const NUMBER_TOKEN = /\d[\d.,]*/g;

// Interpreta "1.234", "1,234.5", "12,5", "0" conservando su formato.
function parseToken(token) {
	const m = token.match(/^(\d{1,3}(?:([.,])\d{3})+|\d+)(?:([.,])(\d+))?$/);
	if (!m) return null;
	const thousands = m[2] || '';
	const decimalSep = m[3] || '';
	if (thousands && decimalSep && thousands === decimalSep) return null;
	const intPart = m[1].split(thousands || '\u0000').join('');
	const decimals = m[4] ? m[4].length : 0;
	return {
		value: parseFloat(intPart + (decimals ? '.' + m[4] : '')),
		thousands,
		decimalSep: decimalSep || (thousands === '.' ? ',' : '.'),
		decimals,
	};
}

function formatNumber(value, fmt) {
	const fixed = value.toFixed(fmt.decimals);
	let [int, dec] = fixed.split('.');
	if (fmt.thousands) {
		int = int.replace(/\B(?=(\d{3})+(?!\d))/g, fmt.thousands);
	}
	return dec ? int + fmt.decimalSep + dec : int;
}

function escapeHtml(str) {
	return str.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Pinta la cifra resaltando las unidades ("kg", "h / ") en un tamaño menor.
function renderValue(el, str) {
	const parts = str.split(/(\d[\d.,]*)/);
	el.innerHTML = parts.map((part) => {
		if (!part) return '';
		if (/^\d/.test(part)) return escapeHtml(part);
		return /[^\s]/.test(part) ? `<span class="dm-unit">${escapeHtml(part.trim())}</span>` : escapeHtml(part);
	}).join('');
	el.__dmLast = el.textContent.trim();
}

function animateValue(el, text) {
	const tokens = text.match(NUMBER_TOKEN) || [];
	const parsed = tokens.map(parseToken);
	const card = el.closest('.panel-pill');

	if (card) {
		card.classList.remove('dm-bump');
		void card.offsetWidth;
		card.classList.add('dm-bump');
	}

	if (reduceMotion || !tokens.length || parsed.some((p) => p === null)) {
		el.__dmPrev = parsed.map((p) => (p ? p.value : 0));
		renderValue(el, text);
		return;
	}

	const from = el.__dmPrev || parsed.map(() => 0);
	const to = parsed.map((p) => p.value);
	const duration = 900;
	const start = performance.now();
	const ease = (t) => 1 - Math.pow(1 - t, 4);

	cancelAnimationFrame(el.__dmRaf);

	const frame = (now) => {
		const t = Math.min(1, (now - start) / duration);
		let i = 0;
		const out = text.replace(NUMBER_TOKEN, () => {
			const p = parsed[i];
			const current = (from[i] || 0) + (to[i] - (from[i] || 0)) * ease(t);
			i++;
			return formatNumber(t === 1 ? p.value : current, p);
		});
		renderValue(el, out);
		if (t < 1) {
			el.__dmRaf = requestAnimationFrame(frame);
		} else {
			el.__dmPrev = to;
		}
	};
	el.__dmRaf = requestAnimationFrame(frame);
}

const valueObserver = new MutationObserver((records) => {
	const changed = new Set();
	records.forEach((r) => {
		const el = r.target.nodeType === 1 ? r.target : r.target.parentElement;
		const value = el && el.closest ? el.closest('.panel-pill .value') : null;
		if (value) changed.add(value);
	});
	changed.forEach((el) => {
		if (el.querySelector(':not(.dm-unit)')) return; // aún muestra el spinner u otro HTML
		const text = el.textContent.trim();
		if (text === el.__dmLast) return; // es nuestra propia escritura
		animateValue(el, text);
		markUpdated();
	});
});

/* ------------------------------------------------------------------ */
/* Tema de Chart.js                                                    */
/* ------------------------------------------------------------------ */
function withAlpha(color, alpha) {
	if (typeof color !== 'string') return color;
	if (color.startsWith('#')) {
		let hex = color.slice(1);
		if (hex.length === 3) hex = hex.split('').map((c) => c + c).join('');
		const n = parseInt(hex.slice(0, 6), 16);
		return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${alpha})`;
	}
	const m = color.match(/rgba?\(([^)]+)\)/);
	if (m) {
		const [r, g, b] = m[1].split(',').map((v) => v.trim());
		return `rgba(${r}, ${g}, ${b}, ${alpha})`;
	}
	return color;
}

function isEmptyChart(chart) {
	const sets = chart.data && chart.data.datasets ? chart.data.datasets : [];
	if (!sets.length) return true;
	return sets.every((ds) => !ds.data || !ds.data.length || ds.data.every((v) => v === null || v === undefined || Number.isNaN(v)));
}

function setProps(target, props) {
	if (!target) return;
	Object.keys(props).forEach((k) => {
		try { target[k] = props[k]; } catch (e) { /* opción de solo lectura */ }
	});
}

function styleScales(scales, muted, grid, family) {
	if (!scales) return;
	Object.keys(scales).forEach((key) => {
		const axis = scales[key];
		if (!axis || typeof axis !== 'object') return;
		const isY = String(axis.axis || key).charAt(0) === 'y';
		setProps(axis.grid, { color: grid, display: isY });
		setProps(axis.border, { display: false });
		setProps(axis.ticks, { color: muted, padding: 8, font: { size: 12, family } });
	});
}

function themeChart(chart) {
	const opts = chart.options;
	const type = chart.config.type;
	const text = cssVar('--dm-text') || '#0f172a';
	const muted = cssVar('--dm-muted') || '#64748b';
	const grid = cssVar('--dm-grid') || 'rgba(15,23,42,.06)';
	const card = cssVar('--dm-card') || '#fff';
	const primary = cssVar('--dm-primary') || '#2563eb';
	const family = cssVar('--dm-font');

	setProps(opts.layout, { padding: { top: 4, right: 6, left: 2, bottom: 0 } });

	if (opts.plugins) {
		if (opts.plugins.title) {
			setProps(opts.plugins.title, {
				color: text,
				align: 'start',
				font: { size: 15, weight: '600', family },
				padding: { top: 0, bottom: 16 },
			});
		}
		if (opts.plugins.legend) {
			setProps(opts.plugins.legend.labels, {
				color: muted,
				usePointStyle: true,
				pointStyle: 'circle',
				boxWidth: 8,
				boxHeight: 8,
				padding: 16,
				font: { size: 12, family },
			});
		}
		setProps(opts.plugins.tooltip, {
			backgroundColor: 'rgba(15, 23, 42, .92)',
			titleColor: '#fff',
			bodyColor: '#e2e8f0',
			padding: 12,
			cornerRadius: 10,
			boxPadding: 6,
			usePointStyle: true,
			titleFont: { size: 13, weight: '600', family },
			bodyFont: { size: 12.5, family },
		});
		if (opts.plugins.datalabels) {
			setProps(opts.plugins.datalabels, { font: { size: 12, weight: '600', family } });
			if (type === 'line') setProps(opts.plugins.datalabels, { color: muted });
		}
	}

	styleScales(opts.scales, muted, grid, family);

	(chart.data.datasets || []).forEach((ds, i) => {
		if (type === 'line') {
			const single = chart.data.datasets.length === 1;
			const color = single
				? primary
				: (Array.isArray(ds.borderColor) ? ds.borderColor[0] : ds.borderColor) || primary;
			Object.assign(ds, {
				borderColor: color,
				pointBackgroundColor: card,
				pointBorderColor: color,
				pointBorderWidth: 2,
				pointRadius: 3.5,
				pointHoverRadius: 7,
				pointHoverBackgroundColor: color,
				borderWidth: 2.5,
				tension: 0.4,
				fill: single,
				backgroundColor: single
					? (ctx) => {
						const area = ctx.chart.chartArea;
						if (!area) return 'transparent';
						const g = ctx.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
						g.addColorStop(0, withAlpha(color, 0.28));
						g.addColorStop(1, withAlpha(color, 0));
						return g;
					}
					: color,
			});
		} else if (type === 'bar') {
			Object.assign(ds, {
				borderRadius: 8,
				borderSkipped: false,
				borderWidth: 0,
				maxBarThickness: 56,
				hoverBorderWidth: 0,
			});
		} else if (type === 'pie' || type === 'doughnut') {
			Object.assign(ds, { borderColor: card, borderWidth: 3, hoverOffset: 10 });
		}
	});
}

function drawEmptyState(chart) {
	const { ctx, width, height } = chart;
	const text = cssVar('--dm-text') || '#0f172a';
	const muted = cssVar('--dm-muted') || '#64748b';
	const family = cssVar('--dm-font') || 'sans-serif';
	const primary = cssVar('--dm-primary') || '#2563eb';
	const cx = width / 2;
	const cy = height / 2 - 18;

	chart.clear();
	ctx.save();

	// Círculo con mini barras
	ctx.fillStyle = withAlpha(primary, 0.1);
	ctx.beginPath();
	ctx.arc(cx, cy - 6, 30, 0, Math.PI * 2);
	ctx.fill();
	ctx.fillStyle = withAlpha(primary, 0.75);
	[[-13, 10], [-3, 18], [7, 6]].forEach(([dx, h]) => {
		const w = 7;
		const x = cx + dx - w / 2 + 3;
		const y = cy + 6 - h;
		ctx.beginPath();
		if (ctx.roundRect) ctx.roundRect(x, y, w, h, 2); else ctx.rect(x, y, w, h);
		ctx.fill();
	});

	ctx.textAlign = 'center';
	ctx.textBaseline = 'middle';
	ctx.fillStyle = text;
	ctx.font = `600 15px ${family}`;
	ctx.fillText('Sin datos para mostrar', cx, cy + 46);
	ctx.fillStyle = muted;
	ctx.font = `13px ${family}`;
	ctx.fillText('Prueba con otro rango de fechas o filtros', cx, cy + 68);
	ctx.restore();
}

function setupChartTheme() {
	const Chart = window.Chart;
	if (!Chart || setupChartTheme.done) return;
	setupChartTheme.done = true;

	Chart.defaults.font.family = cssVar('--dm-font') || Chart.defaults.font.family;
	Chart.defaults.color = cssVar('--dm-muted') || Chart.defaults.color;
	Chart.defaults.animation = Object.assign({}, Chart.defaults.animation, { duration: 900, easing: 'easeOutQuart' });

	// Reemplaza el estado vacío original de dashboard.js
	const original = Chart.registry.plugins.get('dashboard');
	if (original) Chart.unregister(original);

	Chart.register({
		id: 'dmTheme',
		beforeUpdate: themeChart,
		afterDraw(chart) {
			if (isEmptyChart(chart)) drawEmptyState(chart);
		},
	});
}

function refreshCharts() {
	const charts = window.chart || {};
	Object.keys(charts).forEach((k) => {
		if (charts[k] && typeof charts[k].update === 'function') charts[k].update();
	});
}

setupChartTheme();

/* ------------------------------------------------------------------ */
/* Encabezado, atajos de período y botón Actualizar                   */
/* ------------------------------------------------------------------ */
function timeNow() {
	return new Date().toLocaleTimeString('es-CO', { hour: 'numeric', minute: '2-digit' });
}

function markUpdated() {
	const sub = document.querySelector('.dm-hero__sub');
	if (!sub) return;
	sub.classList.remove('is-loading');
	const t = sub.querySelector('.dm-hero__time');
	if (t) t.textContent = `Actualizado ${timeNow()}`;
	const btn = document.querySelector('.dm-refresh');
	if (btn) btn.classList.remove('is-spinning');
}

function markLoading() {
	const sub = document.querySelector('.dm-hero__sub');
	if (sub) {
		sub.classList.add('is-loading');
		const t = sub.querySelector('.dm-hero__time');
		if (t) t.textContent = 'Actualizando…';
	}
	setTimeout(markUpdated, 4000); // por si ninguna cifra cambia
}

function buildHero() {
	const holder = document.getElementById('titulo');
	if (!holder || holder.querySelector('.dm-hero')) return;

	const active = document.querySelector('#nav-dashboard li.active a, #nav-dashboard li a');
	const section = active ? active.textContent.trim() : '';
	const icon = (window.panels || []).find((p) => p.type === 'pill-lg' && p.icon)?.icon || 'chart-line';

	holder.innerHTML = `
		<div class="dm-hero">
			<div class="dm-hero__icon"><i class="fas fa-${icon}" aria-hidden="true"></i></div>
			<div>
				<h2 class="dm-hero__title">Dashboard${section ? ` <span>${section}</span>` : ''}</h2>
				<p class="dm-hero__sub is-loading" aria-live="polite">
					<span class="dm-live" aria-hidden="true"></span>
					<span class="dm-hero__time">Cargando indicadores…</span>
				</p>
			</div>
		</div>`;
}

function buildRefreshButton() {
	const top = document.getElementById('btns-top');
	if (!top || top.querySelector('.dm-refresh') || typeof window.updateFiltersAndLoadPanels !== 'function') return;

	const btn = document.createElement('button');
	btn.type = 'button';
	btn.className = 'btn btn-default dm-refresh';
	btn.title = 'Actualizar datos';
	btn.innerHTML = '<i class="fas fa-sync-alt fa-fw" aria-hidden="true"></i> Actualizar';
	btn.addEventListener('click', () => {
		btn.classList.add('is-spinning');
		markLoading();
		window.updateFiltersAndLoadPanels();
	});
	top.insertBefore(btn, top.querySelector('button[onclick*="toggleFullscreen"]'));
}

function buildPresets() {
	const $ = window.jQuery;
	const filters = document.getElementById('filters');
	if (!$ || !window.moment || !filters || document.querySelector('.dm-presets')) return;

	const ini = $('#dttmpicker_fechaIni').data('DateTimePicker');
	const fin = $('#dttmpicker_fechaFin').data('DateTimePicker');
	if (!ini || !fin) return;

	const m = window.moment;
	const presets = [
		{ key: 'mes', label: 'Este mes', range: () => [m().startOf('month'), m().startOf('month')] },
		{ key: '3m', label: 'Últimos 3 meses', range: () => [m().subtract(2, 'months').startOf('month'), m().startOf('month')] },
		{ key: '6m', label: 'Últimos 6 meses', range: () => [m().subtract(5, 'months').startOf('month'), m().startOf('month')] },
		{ key: 'anio', label: 'Este año', range: () => [m().startOf('year'), m().startOf('month')] },
		{ key: 'todo', label: 'Todo', range: () => [null, null] },
	];

	let applying = false;
	const wrap = document.createElement('div');
	wrap.className = 'dm-presets';
	wrap.innerHTML = '<span class="dm-presets__label">Período:</span>' +
		presets.map((p) => `<button type="button" class="dm-chip" data-key="${p.key}">${p.label}</button>`).join('');
	filters.parentNode.appendChild(wrap);

	const setActive = (key) => {
		wrap.querySelectorAll('.dm-chip').forEach((c) => c.classList.toggle('is-active', c.dataset.key === key));
		try { localStorage.setItem('dm_preset', key || ''); } catch (e) { /* sin almacenamiento */ }
	};

	wrap.addEventListener('click', (e) => {
		const chip = e.target.closest('.dm-chip');
		if (!chip) return;
		const preset = presets.find((p) => p.key === chip.dataset.key);
		const [a, b] = preset.range();
		markLoading();
		setActive(preset.key);
		applying = true;
		setTimeout(() => { applying = false; }, 300);
		if (a === null) {
			fin.clear();
			ini.clear();
		} else {
			fin.minDate(false);
			ini.date(a);
			fin.date(b);
		}
	});

	// Si el usuario cambia las fechas a mano, se quita el resaltado
	$('#dttmpicker_fechaIni, #dttmpicker_fechaFin').on('dp.change', () => {
		if (!applying) setActive(null);
	});

	try {
		const saved = localStorage.getItem('dm_preset');
		if (saved) setActive(saved);
	} catch (e) { /* sin almacenamiento */ }
}

function staggerPanels() {
	document.querySelectorAll('.row-panel-pill > .col-panel').forEach((el, i) => {
		el.style.setProperty('--i', i);
	});
}

function init() {
	buildHero();
	buildRefreshButton();
	buildPresets();
	staggerPanels();
	valueObserver.observe(document.getElementById('tab-dashboard') || body, {
		childList: true,
		characterData: true,
		subtree: true,
	});
	// Si las cifras ya llegaron antes de iniciar el observador
	document.querySelectorAll('.panel-pill .value').forEach((el) => {
		if (!el.querySelector(':not(.dm-unit)') && el.textContent.trim()) {
			animateValue(el, el.textContent.trim());
			markUpdated();
		}
	});
}

if (window.jQuery) {
	window.jQuery(init); // corre después de que dashboard.js crea los paneles
} else {
	document.addEventListener('DOMContentLoaded', init);
}
