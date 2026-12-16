<?php
$taiNama = (string) ($data['nama'] ?? '');
$taiToko = (string) ($data['toko'] ?? '-');
$taiUid  = (int) ($this->userData['id_user'] ?? 0);
?>
<style>
	#content:has(#taiRoot) {
		max-width: 100% !important;
	}

	.tai-root {
		--tai-primary: #0061f2;
		--tai-deep: #0b1f3a;
		--tai-line: #e4e9f2;
		--tai-muted: #64748b;
		max-width: 860px;
		margin: 0 auto;
		display: flex;
		flex-direction: column;
		height: calc(100vh - 150px);
		height: calc(100dvh - 150px);
		min-height: 430px;
		font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
	}

	.tai-hero {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: .75rem;
		padding: .85rem 1rem;
		border-radius: 1rem;
		color: #fff;
		background: radial-gradient(120% 140% at 0% 0%, #1d4ed8 0%, #0b1f3a 55%, #071426 100%);
		box-shadow: 0 .5rem 1.4rem rgba(11, 31, 58, .22);
		position: relative;
		overflow: hidden;
		flex: 0 0 auto;
	}

	.tai-hero::after {
		content: "";
		position: absolute;
		right: -3rem;
		top: -4rem;
		width: 12rem;
		height: 12rem;
		border-radius: 50%;
		background: radial-gradient(circle, rgba(56, 189, 248, .28), rgba(56, 189, 248, 0) 70%);
		pointer-events: none;
	}

	.tai-hero-main {
		display: flex;
		align-items: center;
		gap: .75rem;
		min-width: 0;
	}

	.tai-avatar {
		width: 2.6rem;
		height: 2.6rem;
		flex: 0 0 2.6rem;
		border-radius: .85rem;
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 1.1rem;
		color: #fff;
		background: linear-gradient(135deg, rgba(56, 189, 248, .35), rgba(99, 102, 241, .45));
		border: 1px solid rgba(255, 255, 255, .22);
		box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
	}

	.tai-title {
		font-size: 1.05rem;
		font-weight: 700;
		letter-spacing: .01em;
		display: flex;
		align-items: center;
		gap: .45rem;
		flex-wrap: wrap;
	}

	.tai-pill {
		font-size: .62rem;
		font-weight: 600;
		text-transform: uppercase;
		letter-spacing: .06em;
		padding: .12rem .45rem;
		border-radius: 999px;
		background: rgba(52, 211, 153, .16);
		border: 1px solid rgba(52, 211, 153, .45);
		color: #6ee7b7;
	}

	.tai-sub {
		font-size: .74rem;
		line-height: 1.35;
		color: rgba(255, 255, 255, .72);
		max-width: 34rem;
	}

	.tai-clear {
		flex: 0 0 auto;
		border: 1px solid rgba(255, 255, 255, .25);
		background: rgba(255, 255, 255, .08);
		color: #fff;
		border-radius: 999px;
		font-size: .72rem;
		font-weight: 600;
		padding: .32rem .7rem;
		display: inline-flex;
		align-items: center;
		gap: .35rem;
		cursor: pointer;
		transition: background .15s ease;
	}

	.tai-clear:hover {
		background: rgba(255, 255, 255, .18);
	}

	.tai-chat {
		flex: 1 1 auto;
		overflow-y: auto;
		overscroll-behavior: contain;
		padding: .9rem .15rem .4rem;
		scrollbar-width: thin;
		display: flex;
		flex-direction: column;
	}

	.tai-row {
		display: flex;
		gap: .55rem;
		margin-bottom: .85rem;
		align-items: flex-start;
	}

	.tai-row.user {
		flex-direction: row-reverse;
	}

	.tai-ava {
		width: 1.9rem;
		height: 1.9rem;
		flex: 0 0 1.9rem;
		border-radius: .6rem;
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: .8rem;
		color: #fff;
		background: linear-gradient(135deg, #1d4ed8, #0b1f3a);
		margin-top: .1rem;
	}

	.tai-row.user .tai-ava {
		background: linear-gradient(135deg, #0ea5e9, #2563eb);
	}

	.tai-bubble {
		max-width: min(78%, 40rem);
		background: #fff;
		border: 1px solid var(--tai-line);
		border-radius: .95rem;
		border-top-left-radius: .3rem;
		padding: .65rem .85rem;
		font-size: .9rem;
		line-height: 1.55;
		color: #14213d;
		box-shadow: 0 .18rem .6rem rgba(15, 23, 42, .06);
		word-break: break-word;
		overflow-wrap: anywhere;
		position: relative;
	}

	.tai-row.user .tai-bubble {
		background: linear-gradient(135deg, #0061f2, #3b82f6);
		border: 0;
		border-radius: .95rem;
		border-top-right-radius: .3rem;
		color: #fff;
		box-shadow: 0 .25rem .8rem rgba(0, 97, 242, .25);
	}

	.tai-bubble p {
		margin: 0 0 .45rem;
	}

	.tai-bubble p:last-child {
		margin-bottom: 0;
	}

	.tai-bubble ul,
	.tai-bubble ol {
		margin: .25rem 0 .5rem;
		padding-left: 1.15rem;
	}

	.tai-bubble li {
		margin-bottom: .18rem;
	}

	.tai-bubble strong {
		font-weight: 700;
	}

	.tai-bubble code {
		background: rgba(15, 23, 42, .06);
		color: #0b1f3a;
		padding: .05rem .3rem;
		border-radius: .3rem;
		font-size: .82em;
	}

	.tai-bubble .tai-h {
		font-weight: 700;
		margin: .5rem 0 .3rem;
		color: #0b1f3a;
	}

	.tai-bubble .tai-pre {
		background: #0b1220;
		color: #dbeafe;
		padding: .6rem .7rem;
		border-radius: .55rem;
		font-size: .76rem;
		overflow-x: auto;
		margin: .4rem 0;
	}

	.tai-row.user .tai-bubble code {
		background: rgba(255, 255, 255, .2);
		color: #fff;
	}

	.tai-bubble a {
		color: #0369a1;
	}

	.tai-row.user .tai-bubble a {
		color: #fff;
		text-decoration: underline;
	}

	.tai-time {
		display: block;
		font-size: .62rem;
		color: var(--tai-muted);
		margin-top: .4rem;
		opacity: .8;
	}

	.tai-row.user .tai-time {
		color: rgba(255, 255, 255, .75);
		text-align: right;
	}

	.tai-copy {
		position: absolute;
		top: .35rem;
		right: .35rem;
		border: 0;
		background: rgba(15, 23, 42, .05);
		color: var(--tai-muted);
		width: 1.5rem;
		height: 1.5rem;
		border-radius: .4rem;
		cursor: pointer;
		opacity: 0;
		transition: opacity .15s ease;
		font-size: .68rem;
	}

	.tai-row.ai:hover .tai-copy {
		opacity: 1;
	}

	.tai-thinking {
		display: flex;
		align-items: center;
		gap: .5rem;
		color: var(--tai-muted);
		font-size: .8rem;
	}

	.tai-dots {
		display: inline-flex;
		gap: .2rem;
		align-items: center;
	}

	.tai-dots i {
		width: .36rem;
		height: .36rem;
		border-radius: 50%;
		background: #3b82f6;
		animation: tai-bounce 1s infinite ease-in-out;
	}

	.tai-dots i:nth-child(2) {
		animation-delay: .15s;
	}

	.tai-dots i:nth-child(3) {
		animation-delay: .3s;
	}

	@keyframes tai-bounce {
		0%, 80%, 100% { transform: translateY(0); opacity: .4; }
		40% { transform: translateY(-.28rem); opacity: 1; }
	}

	.tai-elapsed {
		margin-left: auto;
		font-variant-numeric: tabular-nums;
		opacity: .7;
		font-size: .72rem;
	}

	.tai-welcome {
		text-align: left;
		padding: .25rem .15rem;
		margin: auto 0;
		width: 100%;
	}

	.tai-welcome h6 {
		font-size: .95rem;
		font-weight: 700;
		color: #0b1f3a;
		margin: 0 0 .2rem;
	}

	.tai-welcome p {
		font-size: .8rem;
		color: var(--tai-muted);
		margin: 0 0 .75rem;
	}

	.tai-chips {
		display: flex;
		flex-wrap: wrap;
		gap: .4rem;
	}

	.tai-chip {
		border: 1px solid #d8e0ee;
		background: #fff;
		color: #1e3a5f;
		border-radius: 999px;
		padding: .38rem .7rem;
		font-size: .76rem;
		font-weight: 500;
		cursor: pointer;
		text-align: left;
		transition: border-color .15s ease, background .15s ease, transform .12s ease;
	}

	.tai-chip:hover {
		border-color: #93b4f5;
		background: #f2f7ff;
		transform: translateY(-1px);
	}

	.tai-chip i {
		color: var(--tai-primary);
		margin-right: .3rem;
		font-size: .72rem;
	}

	.tai-compose {
		flex: 0 0 auto;
		display: flex;
		align-items: flex-end;
		gap: .5rem;
		background: #fff;
		border: 1px solid var(--tai-line);
		border-radius: .95rem;
		padding: .45rem .5rem .45rem .8rem;
		box-shadow: 0 .35rem 1rem rgba(15, 23, 42, .07);
		margin-top: .25rem;
	}

	.tai-compose:focus-within {
		border-color: #93b4f5;
		box-shadow: 0 .35rem 1.1rem rgba(0, 97, 242, .13);
	}

	.tai-compose textarea {
		flex: 1 1 auto;
		border: 0;
		outline: none;
		resize: none;
		font-size: .88rem;
		line-height: 1.45;
		max-height: 7rem;
		padding: .3rem 0;
		background: transparent;
		color: #14213d;
	}

	.tai-send {
		flex: 0 0 auto;
		width: 2.35rem;
		height: 2.35rem;
		border: 0;
		border-radius: .75rem;
		background: linear-gradient(135deg, #0061f2, #3b82f6);
		color: #fff;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		cursor: pointer;
		transition: opacity .15s ease, transform .12s ease;
		box-shadow: 0 .25rem .7rem rgba(0, 97, 242, .28);
	}

	.tai-send:disabled {
		opacity: .45;
		cursor: not-allowed;
		box-shadow: none;
	}

	.tai-send:not(:disabled):hover {
		transform: translateY(-1px);
	}

	.tai-foot {
		flex: 0 0 auto;
		display: flex;
		justify-content: space-between;
		gap: .5rem;
		font-size: .66rem;
		color: #94a3b8;
		padding: .4rem .25rem 0;
	}

	.tai-foot .tai-scope {
		text-align: right;
	}

	.tai-error {
		color: #b91c1c;
	}

	.tai-error .tai-retry {
		margin-top: .45rem;
		border: 1px solid #fecaca;
		background: #fef2f2;
		color: #b91c1c;
		border-radius: .45rem;
		font-size: .72rem;
		padding: .22rem .55rem;
		cursor: pointer;
	}

	@media (max-width: 575.98px) {
		.tai-root {
			height: calc(100dvh - 132px);
			min-height: 380px;
		}

		.tai-hero {
			padding: .7rem .8rem;
		}

		.tai-sub {
			display: none;
		}

		.tai-bubble {
			max-width: 84%;
			font-size: .86rem;
		}

		.tai-clear span {
			display: none;
		}

		.tai-foot .tai-scope {
			display: none;
		}
	}
</style>

<div class="tai-root" id="taiRoot"
	data-base="<?= PV::BASE_URL ?>"
	data-uid="<?= $taiUid ?>"
	data-can-sales="<?= !empty($data['can_sales']) ? 1 : 0 ?>"
	data-nama="<?= htmlspecialchars($taiNama, ENT_QUOTES) ?>">

	<div class="tai-hero">
		<div class="tai-hero-main">
			<div class="tai-avatar"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
			<div>
				<div class="tai-title">Tanya AI <span class="tai-pill"><i class="fa-solid fa-lock"></i> read-only</span></div>
				<div class="tai-sub">Tanya data toko atau cara pakai ORINS — jawaban dibaca langsung dari database.</div>
			</div>
		</div>
		<button type="button" class="tai-clear" id="taiClear" title="Mulai percakapan baru">
			<i class="fa-solid fa-rotate-left"></i><span>Baru</span>
		</button>
	</div>

	<div class="tai-chat" id="taiChat" aria-live="polite"></div>

	<div class="tai-compose">
		<textarea id="taiInput" rows="1" maxlength="1500" placeholder="Tanya data atau cara pakai ORINS…" autocomplete="off"></textarea>
		<button class="tai-send" id="taiSend" type="button" aria-label="Kirim pertanyaan">
			<i class="fa-solid fa-paper-plane"></i>
		</button>
	</div>

	<div class="tai-foot">
		<span><i class="fa-solid fa-circle-info"></i> AI bisa salah — periksa angka penting.</span>
		<span class="tai-scope"><?= htmlspecialchars($taiToko, ENT_QUOTES) ?> · <?= htmlspecialchars($taiNama, ENT_QUOTES) ?></span>
	</div>
</div>

<script>
(function () {
	var root = document.getElementById('taiRoot');
	if (!root || root.dataset.taiReady === '1') {
		return;
	}
	root.dataset.taiReady = '1';

	var BASE = root.getAttribute('data-base') || '/';
	var UID = root.getAttribute('data-uid') || '0';
	var CAN_SALES = root.getAttribute('data-can-sales') === '1';
	var STORE = 'tanya_ai_chat_v1_' + UID;
	var chat = document.getElementById('taiChat');
	var input = document.getElementById('taiInput');
	var sendBtn = document.getElementById('taiSend');
	var clearBtn = document.getElementById('taiClear');

	var messages = [];
	var busy = false;
	var pendingEl = null;
	var pollTimer = null;
	var statusTimer = null;
	var pendingSince = 0;

	var SUGGESTIONS = CAN_SALES ? [
		{ icon: 'fa-chart-line', text: 'Ringkasan penjualan 7 hari terakhir di toko saya' },
		{ icon: 'fa-boxes-stacked', text: 'Stok barang apa yang perlu segera diisi?' },
		{ icon: 'fa-file-invoice-dollar', text: 'Piutang yang sudah jatuh tempo' },
		{ icon: 'fa-clipboard-list', text: 'Bagaimana cara membuat SPK baru?' },
		{ icon: 'fa-truck-ramp-box', text: 'Cara input barang masuk dari supplier' }
	] : [
		{ icon: 'fa-boxes-stacked', text: 'Stok barang apa yang perlu segera diisi?' },
		{ icon: 'fa-file-invoice-dollar', text: 'Tagihan/piutang yang sudah jatuh tempo' },
		{ icon: 'fa-clipboard-list', text: 'Bagaimana cara membuat SPK baru?' },
		{ icon: 'fa-truck-ramp-box', text: 'Cara input barang masuk dari supplier' },
		{ icon: 'fa-list-check', text: 'Berapa order yang masih berjalan hari ini?' },
		{ icon: 'fa-users', text: 'Berapa pelanggan aktif di toko saya?' }
	];

	var STATUS_STEPS = [
		'Membaca struktur data…',
		'Menjalankan query…',
		'Menyusun jawaban…'
	];

	function esc(s) {
		return String(s === null || s === undefined ? '' : s)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}

	function inline(s) {
		return esc(s)
			.replace(/`([^`]+)`/g, '<code>$1</code>')
			.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
			.replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>')
			.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
	}

	function renderMarkdown(src) {
		var lines = String(src || '').replace(/\r/g, '').split('\n');
		var out = [];
		var list = null;
		var code = null;

		function closeList() {
			if (list) {
				out.push('</' + list + '>');
				list = null;
			}
		}

		for (var i = 0; i < lines.length; i++) {
			var ln = lines[i];

			if (/^```/.test(ln)) {
				if (code === null) {
					closeList();
					code = [];
				} else {
					out.push('<pre class="tai-pre">' + esc(code.join('\n')) + '</pre>');
					code = null;
				}
				continue;
			}
			if (code !== null) {
				code.push(ln);
				continue;
			}
			if (!ln.trim()) {
				closeList();
				continue;
			}

			var h = ln.match(/^(#{1,4})\s+(.*)$/);
			if (h) {
				closeList();
				out.push('<div class="tai-h">' + inline(h[2]) + '</div>');
				continue;
			}

			var ul = ln.match(/^\s*[-•*]\s+(.*)$/);
			var ol = ln.match(/^\s*\d+[.)]\s+(.*)$/);
			if (ul) {
				if (list !== 'ul') { closeList(); out.push('<ul>'); list = 'ul'; }
				out.push('<li>' + inline(ul[1]) + '</li>');
				continue;
			}
			if (ol) {
				if (list !== 'ol') { closeList(); out.push('<ol>'); list = 'ol'; }
				out.push('<li>' + inline(ol[1]) + '</li>');
				continue;
			}

			closeList();
			out.push('<p>' + inline(ln) + '</p>');
		}
		closeList();
		if (code !== null) {
			out.push('<pre class="tai-pre">' + esc(code.join('\n')) + '</pre>');
		}
		return out.join('');
	}

	function nowLabel() {
		var d = new Date();
		return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
	}

	function scrollBottom(smooth) {
		if (!chat) { return; }
		chat.scrollTo({ top: chat.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
	}

	function aiAvatar() {
		var a = document.createElement('div');
		a.className = 'tai-ava';
		a.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i>';
		return a;
	}

	function userAvatar() {
		var a = document.createElement('div');
		a.className = 'tai-ava';
		a.innerHTML = '<i class="fa-solid fa-user"></i>';
		return a;
	}

	function addRow(role, html, opts) {
		opts = opts || {};
		var row = document.createElement('div');
		row.className = 'tai-row ' + (role === 'user' ? 'user' : 'ai');
		row.appendChild(role === 'user' ? userAvatar() : aiAvatar());

		var bubble = document.createElement('div');
		bubble.className = 'tai-bubble' + (opts.className ? ' ' + opts.className : '');
		bubble.innerHTML = html;
		row.appendChild(bubble);

		if (role !== 'user' && opts.copyText) {
			var copy = document.createElement('button');
			copy.type = 'button';
			copy.className = 'tai-copy';
			copy.title = 'Salin jawaban';
			copy.innerHTML = '<i class="fa-regular fa-copy"></i>';
			copy.addEventListener('click', function () {
				var done = function () {
					copy.innerHTML = '<i class="fa-solid fa-check"></i>';
					setTimeout(function () { copy.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1400);
				};
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(opts.copyText).then(done).catch(function () {});
				} else {
					var ta = document.createElement('textarea');
					ta.value = opts.copyText;
					document.body.appendChild(ta);
					ta.select();
					try { document.execCommand('copy'); done(); } catch (e) {}
					document.body.removeChild(ta);
				}
			});
			bubble.appendChild(copy);
		}

		chat.appendChild(row);
		scrollBottom(true);
		return bubble;
	}

	function addMessage(role, content) {
		var html = role === 'user'
			? '<div>' + esc(content).replace(/\n/g, '<br>') + '</div><span class="tai-time">' + nowLabel() + '</span>'
			: renderMarkdown(content) + '<span class="tai-time">' + nowLabel() + '</span>';

		return addRow(role, html, { copyText: role === 'ai' ? content : '' });
	}

	function renderWelcome() {
		if (!chat) { return; }
		chat.innerHTML = '';

		var wrap = document.createElement('div');
		wrap.className = 'tai-welcome';

		var h = document.createElement('h6');
		h.textContent = 'Mau tanya apa hari ini?';
		wrap.appendChild(h);

		var p = document.createElement('p');
		p.textContent = 'AI akan membaca struktur aplikasi dan database (hanya baca) lalu menjawab dengan angka dan langkah konkret.';
		wrap.appendChild(p);

		var chips = document.createElement('div');
		chips.className = 'tai-chips';
		SUGGESTIONS.forEach(function (s) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'tai-chip';
			b.innerHTML = '<i class="fa-solid ' + s.icon + '"></i>' + esc(s.text);
			b.addEventListener('click', function () {
				send(s.text);
			});
			chips.appendChild(b);
		});
		wrap.appendChild(chips);
		chat.appendChild(wrap);
	}

	function renderAll() {
		if (!messages.length) {
			renderWelcome();
			return;
		}
		chat.innerHTML = '';
		messages.forEach(function (m) {
			addMessage(m.role, m.content);
		});
		scrollBottom(false);
	}

	function save() {
		try {
			localStorage.setItem(STORE, JSON.stringify(messages.slice(-16)));
		} catch (e) {}
	}

	function load() {
		try {
			var raw = localStorage.getItem(STORE);
			if (!raw) { return; }
			var arr = JSON.parse(raw);
			if (Array.isArray(arr)) {
				messages = arr.filter(function (m) {
					return m && (m.role === 'user' || m.role === 'assistant') && typeof m.content === 'string';
				}).slice(-16);
			}
		} catch (e) {
			messages = [];
		}
	}

	function setBusy(state) {
		busy = state;
		if (sendBtn) { sendBtn.disabled = state; }
		if (input) { input.disabled = false; }
	}

	function clearPending() {
		if (pollTimer) { clearTimeout(pollTimer); pollTimer = null; }
		if (statusTimer) { clearInterval(statusTimer); statusTimer = null; }
		if (pendingEl && pendingEl.parentNode) { pendingEl.parentNode.removeChild(pendingEl); }
		pendingEl = null;
	}

	function addPending() {
		pendingSince = Date.now();
		var bubble = addRow('ai', '');
		bubble.innerHTML = '<div class="tai-thinking">' +
			'<span class="tai-dots"><i></i><i></i><i></i></span>' +
			'<span class="tai-status">' + esc(STATUS_STEPS[0]) + '</span>' +
			'<span class="tai-elapsed">0s</span>' +
			'</div>';
		pendingEl = bubble.parentNode;

		var statusEl = bubble.querySelector('.tai-status');
		var elapsedEl = bubble.querySelector('.tai-elapsed');
		var step = 0;

		statusTimer = setInterval(function () {
			var secs = Math.floor((Date.now() - pendingSince) / 1000);
			elapsedEl.textContent = secs + 's';
			if (secs > 0 && secs % 8 === 0 && step < STATUS_STEPS.length - 1) {
				step++;
				statusEl.textContent = STATUS_STEPS[step];
			}
		}, 1000);

		return bubble;
	}

	function fail(message, retryText) {
		clearPending();
		setBusy(false);

		var bubble = addRow('ai', '<div class="tai-error">' + esc(message) + '</div>', { className: 'tai-error-bubble' });
		if (retryText) {
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'tai-retry';
			btn.innerHTML = '<i class="fa-solid fa-rotate-right"></i> Coba lagi';
			btn.addEventListener('click', function () {
				if (bubble.parentNode) { bubble.parentNode.removeChild(bubble); }
				send(retryText);
			});
			bubble.querySelector('.tai-error').appendChild(btn);
		}
	}

	function poll(job, question) {
		var started = Date.now();
		var MAX_MS = 200000;

		function tick() {
			if (!document.body.contains(root)) {
				return;
			}
			if (Date.now() - started > MAX_MS) {
				fail('Jawaban memakan waktu terlalu lama. Coba pertanyaan yang lebih spesifik.', question);
				return;
			}

			fetch(BASE + 'Tanya_AI/poll/' + encodeURIComponent(job), {
				credentials: 'same-origin',
				cache: 'no-store'
			}).then(function (r) {
				return r.json();
			}).then(function (res) {
				if (!res || !res.ok) {
					fail((res && res.error) || 'Gagal mengambil jawaban.', question);
					return;
				}
				if (res.status === 'done') {
					clearPending();
					setBusy(false);
					messages.push({ role: 'assistant', content: res.answer });
					save();
					addMessage('ai', res.answer);
				} else if (res.status === 'error') {
					fail(res.error || 'Terjadi kesalahan saat menjawab.', question);
				} else {
					pollTimer = setTimeout(tick, 1500);
				}
			}).catch(function () {
				pollTimer = setTimeout(tick, 2500);
			});
		}

		pollTimer = setTimeout(tick, 900);
	}

	function send(text) {
		text = String(text || '').trim();
		if (!text || busy) { return; }

		var welcome = chat.querySelector('.tai-welcome');
		if (welcome) {
			chat.innerHTML = '';
		}

		setBusy(true);
		input.value = '';
		autoGrow();

		var history = messages.slice(-8);
		messages.push({ role: 'user', content: text });
		save();
		addMessage('user', text);
		addPending();

		fetch(BASE + 'Tanya_AI/ask', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ q: text, history: history })
		}).then(function (r) {
			return r.json();
		}).then(function (res) {
			if (!res || !res.ok) {
				if (res && res.denied) {
					clearPending();
					setBusy(false);
					messages.push({ role: 'assistant', content: res.error });
					save();
					addMessage('ai', res.error);
					return;
				}
				fail((res && res.error) || 'Gagal mengirim pertanyaan.', text);
				return;
			}
			poll(res.job, text);
		}).catch(function () {
			fail('Koneksi ke server terputus. Coba lagi.', text);
		});
	}

	function autoGrow() {
		if (!input) { return; }
		input.style.height = 'auto';
		input.style.height = Math.min(input.scrollHeight, 112) + 'px';
	}

	if (input) {
		input.addEventListener('input', autoGrow);
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey) {
				e.preventDefault();
				send(input.value);
			}
		});
	}

	if (sendBtn) {
		sendBtn.addEventListener('click', function () {
			send(input.value);
		});
	}

	if (clearBtn) {
		clearBtn.addEventListener('click', function () {
			if (busy) { return; }
			if (messages.length && !window.confirm('Hapus riwayat percakapan ini?')) {
				return;
			}
			messages = [];
			try { localStorage.removeItem(STORE); } catch (e) {}
			renderWelcome();
			input.focus();
		});
	}

	load();
	renderAll();
	setTimeout(function () { if (!busy && messages.length === 0) { input.focus(); } }, 250);
})();
</script>
