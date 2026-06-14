/**
 * Phase 8 — help chatbot client.
 *
 * Sub-step 4 build: real REST round-trip, typing indicator, sessionStorage
 * persistence (history + panel open state), error handling for 429 + network.
 */
(function () {
	'use strict';

	const root = document.querySelector('.fm-chatbot');
	if (!root) return;

	const config       = window.fmChatbot || {};
	const fab          = root.querySelector('.fm-chatbot__fab');
	const panel        = root.querySelector('.fm-chatbot__panel');
	const closeBtn     = root.querySelector('.fm-chatbot__close');
	const messagesList = root.querySelector('.fm-chatbot__messages');
	const chipsList    = root.querySelector('.fm-chatbot__quick-replies');
	const form         = root.querySelector('.fm-chatbot__form');
	const input        = root.querySelector('.fm-chatbot__input');
	const sendBtn      = root.querySelector('.fm-chatbot__send');

	const STORAGE_HISTORY = 'fm_chatbot_history';
	const STORAGE_OPEN    = 'fm_chatbot_open';
	const HISTORY_CAP     = 30;  // messages kept in sessionStorage + sent to server (last 10)
	const SEND_HISTORY_N  = 10;

	let history = loadHistory();
	let busy    = false;

	// ─── Lifecycle ────────────────────────────────────────────────
	function openPanel() {
		panel.hidden = false;
		root.setAttribute('data-fm-open', 'true');
		fab.setAttribute('aria-expanded', 'true');
		sessionStorage.setItem(STORAGE_OPEN, '1');

		if (history.length === 0) {
			seedGreeting();
		}
		setTimeout(() => input.focus(), 50);
		scrollToBottom();
	}

	function closePanel() {
		panel.hidden = true;
		root.removeAttribute('data-fm-open');
		fab.setAttribute('aria-expanded', 'false');
		sessionStorage.removeItem(STORAGE_OPEN);
		fab.focus();
	}

	function togglePanel() {
		if (panel.hidden) openPanel();
		else closePanel();
	}

	// ─── Seed + restore ───────────────────────────────────────────
	function seedGreeting() {
		const greeting = (config.initial && config.initial.greeting) ||
			'<p>Hi! How can I help?</p>';
		const chips = (config.initial && config.initial.quick_replies) || [];
		appendBotMessage(greeting, [], chips, /*seed*/ true);
	}

	function restoreHistory() {
		if (!history.length) return;
		messagesList.innerHTML = '';
		history.forEach(m => {
			if (m.role === 'user') {
				renderUserBubble(m.text);
			} else if (m.role === 'bot') {
				renderBotBubble(m.html, m.sources);
			}
		});
		// Re-render the most recent follow_ups (only from the latest bot message).
		const last = [...history].reverse().find(m => m.role === 'bot');
		renderChips((last && last.follow_ups) || []);
	}

	// ─── Render ────────────────────────────────────────────────────
	function renderUserBubble(text) {
		const li = document.createElement('li');
		li.className = 'fm-chatbot__message fm-chatbot__message--user';
		li.textContent = text;
		messagesList.appendChild(li);
	}

	function renderBotBubble(html, sources) {
		const li = document.createElement('li');
		li.className = 'fm-chatbot__message fm-chatbot__message--bot';
		li.innerHTML = html;
		if (sources && sources.length) {
			const src = document.createElement('div');
			src.className = 'fm-chatbot__sources';
			src.innerHTML = 'See: ' + sources.map(s =>
				`<a href="${escapeAttr(s.url)}" target="_blank" rel="noopener">${escapeHtml(s.title)}</a>`
			).join(' · ');
			li.appendChild(src);
		}
		messagesList.appendChild(li);
	}

	function renderChips(chips) {
		chipsList.innerHTML = '';
		if (!chips || !chips.length) return;
		chips.forEach(chip => {
			const li = document.createElement('li');
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'fm-chatbot__chip';
			btn.textContent = chip.label;
			btn.addEventListener('click', () => {
				if (busy) return;
				sendMessage(chip.query);
			});
			li.appendChild(btn);
			chipsList.appendChild(li);
		});
	}

	function appendUserMessage(text) {
		renderUserBubble(text);
		history.push({ role: 'user', text });
		saveHistory();
		scrollToBottom();
	}

	function appendBotMessage(html, sources, follow_ups, seed) {
		renderBotBubble(html, sources);
		renderChips(follow_ups);
		// Don't persist the seed greeting — it'll be re-rendered from config on next open.
		if (!seed) {
			history.push({ role: 'bot', html, sources: sources || [], follow_ups: follow_ups || [] });
			saveHistory();
		}
		scrollToBottom();
	}

	// ─── Typing indicator ─────────────────────────────────────────
	function showTyping() {
		const li = document.createElement('li');
		li.className = 'fm-chatbot__message fm-chatbot__message--typing';
		li.id = 'fm-chatbot-typing';
		li.innerHTML = '<span></span><span></span><span></span>';
		li.setAttribute('aria-label', 'Assistant is typing');
		messagesList.appendChild(li);
		scrollToBottom();
	}
	function hideTyping() {
		const el = document.getElementById('fm-chatbot-typing');
		if (el) el.remove();
	}

	// ─── Send flow ────────────────────────────────────────────────
	async function sendMessage(text) {
		const trimmed = (text || '').trim();
		if (!trimmed || busy) return;

		appendUserMessage(trimmed);
		input.value = '';
		chipsList.innerHTML = '';
		setBusy(true);
		showTyping();

		try {
			const payload = {
				message:      trimmed,
				page_context: config.context || 'other',
				history:      lastNHistory(SEND_HISTORY_N),
			};

			const resp = await fetch(config.rest_url, {
				method:      'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce':   config.nonce || '',
				},
				body: JSON.stringify(payload),
			});

			hideTyping();

			if (resp.status === 429) {
				const data = await resp.json().catch(() => ({}));
				appendBotMessage(
					'<p>' + escapeHtml(data.message || 'You\'re sending messages too fast. Take a short break and try again in a few minutes.') + '</p>',
					[], []
				);
				return;
			}

			if (!resp.ok) {
				appendBotMessage('<p>Sorry — I couldn\'t reach the server. Please try again in a moment.</p>', [], []);
				return;
			}

			const data = await resp.json();
			appendBotMessage(
				data.reply || '<p>(Empty reply.)</p>',
				data.sources || [],
				data.follow_ups || []
			);
		} catch (err) {
			hideTyping();
			appendBotMessage('<p>Sorry — network error. Check your connection and try again.</p>', [], []);
		} finally {
			setBusy(false);
		}
	}

	function setBusy(b) {
		busy = b;
		input.disabled = b;
		sendBtn.disabled = b;
	}

	// ─── sessionStorage helpers ───────────────────────────────────
	function loadHistory() {
		try {
			const raw = sessionStorage.getItem(STORAGE_HISTORY);
			return raw ? JSON.parse(raw) : [];
		} catch (e) {
			return [];
		}
	}
	function saveHistory() {
		try {
			// Cap so storage doesn't grow unbounded.
			const capped = history.slice(-HISTORY_CAP);
			history = capped;
			sessionStorage.setItem(STORAGE_HISTORY, JSON.stringify(capped));
		} catch (e) {
			/* quota or private-mode — silently skip */
		}
	}
	function lastNHistory(n) {
		// Send a compact [{role, text}] view to the server — strip HTML, drop sources/follow_ups.
		return history.slice(-n).map(m => ({
			role: m.role,
			text: m.role === 'user' ? m.text : stripHtml(m.html || m.text || ''),
		}));
	}

	// ─── Utilities ────────────────────────────────────────────────
	function scrollToBottom() {
		messagesList.scrollTop = messagesList.scrollHeight;
	}
	function stripHtml(s) {
		const tmp = document.createElement('div');
		tmp.innerHTML = String(s);
		return tmp.textContent || '';
	}
	function escapeHtml(s) {
		return String(s).replace(/[&<>"']/g, c => ({
			'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
		}[c]));
	}
	function escapeAttr(s) { return escapeHtml(s); }

	// ─── Wire events ──────────────────────────────────────────────
	fab.addEventListener('click', togglePanel);
	closeBtn.addEventListener('click', closePanel);
	form.addEventListener('submit', e => {
		e.preventDefault();
		sendMessage(input.value);
	});
	document.addEventListener('keydown', e => {
		if (e.key === 'Escape' && !panel.hidden) closePanel();
	});

	// ─── Restore on load ──────────────────────────────────────────
	if (history.length) {
		restoreHistory();
	}
	if (sessionStorage.getItem(STORAGE_OPEN) === '1') {
		openPanel();
	}
})();
