// JavaScript Document
startList = function() {
	if (document.all&&document.getElementById) {
		navRoot = document.getElementById("navh");
		for (i=0; i<navRoot.childNodes.length; i++) {
			node = navRoot.childNodes[i];
			if (node.nodeName=="LI") {
				node.onmouseover=function() {
					this.className+=" over";
				}
				node.onmouseout=function() {
					this.className=this.className.replace(" over", "");
				}
			}
		}
	}
}
window.onload=startList;
function confirmPostDelete(url) {
	if (confirm('Apagar de vez? Não dá para desfazer.')) location.href = url;
}

/* Menu no celular, atalhos de teclado na luta e proteção contra clique duplo. */
document.addEventListener('DOMContentLoaded', function () {
	var b = document.getElementById('abrir-menu');
	if (b) b.onclick = function () {
		b.setAttribute('aria-expanded', document.body.classList.toggle('menu-aberto'));
	};
	document.addEventListener('submit', function (ev) {
		if (ev.defaultPrevented) return;
		if (ev.target.dataset.enviado) { ev.preventDefault(); return; }
		ev.target.dataset.enviado = '1';
	});
	document.addEventListener('keydown', function (ev) {
		var g = document.querySelectorAll('.golpes button');
		if (!g.length || ev.ctrlKey || ev.altKey || ev.metaKey || ev.repeat) return;
		var x = g[+ev.key - 1];
		if (x && !x.disabled) x.click();
	});
	document.querySelectorAll('[data-valor]').forEach(function (x) {
		x.onclick = function () { x.closest('form').querySelector('input[type=text]').value = x.dataset.valor; };
	});
});
window.addEventListener('pageshow', function () {
	document.querySelectorAll('form[data-enviado]').forEach(function (f) { delete f.dataset.enviado; });
});

/* Contagem regressiva das poções em uso. */
document.addEventListener('DOMContentLoaded', function () {
	var t0 = Date.now(), all = document.querySelectorAll('.contagem');
	if (!all.length) return;
	var timer = setInterval(function () {
		var gone = Math.floor((Date.now() - t0) / 1000), alive = 0;
		all.forEach(function (c) {
			var s = c.dataset.resta - gone;
			if (s <= 0) { if (c.dataset.recarrega) { clearInterval(timer); setTimeout(function () { location.reload(); }, 1500); return; } if (c.parentNode) c.parentNode.style.display = 'none'; return; }
			alive++;
			c.textContent = (s >= 3600 ? Math.floor(s / 3600) + ':' + ('0' + Math.floor(s % 3600 / 60)).slice(-2) : Math.floor(s / 60)) + ':' + ('0' + s % 60).slice(-2);
			c.classList.toggle('acabando', s <= 60);
		});
		if (!alive) clearInterval(timer);
	}, 1000);
});

/* Inventário: escolher, filtrar, dois cliques e arrastar. Sem JavaScript os links fazem o mesmo. */
document.addEventListener('DOMContentLoaded', function () {
	var inv = document.querySelector('.inventario');
	if (!inv) return;
	var details = inv.querySelectorAll('.detalhe'), tip = inv.querySelector('.dica'), drag = null;
	function show(cell) {
		inv.querySelectorAll('a.quadro[data-item]').forEach(function (c) { c.classList.toggle('ativo', c === cell); });
		details.forEach(function (d) { d.hidden = d.dataset.item !== cell.dataset.item; });
		tip.hidden = true;
		inv.querySelector('.detalhes').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
	}
	function act(cell) {
		var b = inv.querySelector('.detalhe[data-item="' + cell.dataset.item + '"] button');
		if (b && !b.disabled) b.click();
	}
	inv.querySelectorAll('a.quadro[data-item]').forEach(function (c) {
		c.addEventListener('click', function (e) { e.preventDefault(); show(c); });
		c.addEventListener('dblclick', function () { act(c); });
		c.addEventListener('dragstart', function (e) {
			drag = c;
			e.dataTransfer.setData('text/plain', c.dataset.item);
			e.dataTransfer.effectAllowed = 'move';
			var s = !c.dataset.usado && inv.querySelector('[data-slot="' + c.dataset.espaco + '"]');
			if (s) s.classList.add('alvo');
		});
		c.addEventListener('dragend', function () {
			drag = null;
			inv.querySelectorAll('.alvo').forEach(function (s) { s.classList.remove('alvo'); });
		});
	});
	[['.boneco', false], ['.bolsa', true]].forEach(function (z) { // personagem recebe da bolsa, e a bolsa do personagem
		var el = inv.querySelector(z[0]);
		function ok() { return drag && !!drag.dataset.usado === z[1]; }
		el.addEventListener('dragover', function (e) { if (ok()) e.preventDefault(); });
		el.addEventListener('drop', function (e) { if (ok()) { e.preventDefault(); act(drag); } });
	});
	inv.querySelectorAll('[data-filtro]').forEach(function (b) {
		b.addEventListener('click', function () {
			inv.querySelectorAll('[data-filtro]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
			inv.querySelectorAll('.bolsa a.quadro').forEach(function (c) { c.hidden = !!b.dataset.filtro && c.dataset.tipo !== b.dataset.filtro; });
		});
	});
});

/* Mina: mostra quanto cada turno paga na mina escolhida. */
document.addEventListener('DOMContentLoaded', function () {
	var form = document.querySelector('.mina');
	if (!form) return;
	function update() {
		var m = form.querySelector('[name=mina]:checked');
		if (m) form.querySelectorAll('[data-parte]').forEach(function (x) { x.textContent = Math.round(m.dataset.dia * x.dataset.parte).toLocaleString('pt-BR'); });
	}
	form.addEventListener('change', update);
	update();
});

/* Cenas: depois de um tempo o personagem para. */
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('.cena-viva[data-dura]').forEach(function (c) {
		setTimeout(function () {
			c.querySelectorAll('.longe,.perto,.frente-chao').forEach(function (x) { x.style.animationPlayState = 'paused'; });
			var h = c.querySelector('.heroi-svg');
			h.classList.remove('anda', 'forja');
			h.classList.add('parado');
		}, +c.dataset.dura);
	});
});

/* Luta: mostra o último turno golpe a golpe. Os botões continuam livres o tempo todo. */
document.addEventListener('DOMContentLoaded', function () {
	var arena = document.querySelector('.arena[data-eventos]');
	if (!arena || arena.classList.contains('com-palco') || !document.body.animate || matchMedia('(prefers-reduced-motion:reduce)').matches) return;
	var ev = JSON.parse(arena.dataset.eventos || '[]').filter(function (x) { return x.type !== 'guarda'; });
	var cards = arena.querySelectorAll('.lutador'), side = { a: cards[0], b: cards[1] }, fell = arena.dataset.caiu;
	function bar(w) {
		var m = side[w].querySelector('.barra span').textContent.split('/');
		return { el: side[w].querySelector('.barra i'), hp: parseInt(m[0], 10), max: parseInt(m[1], 10) };
	}
	function fall() { if (fell) side[fell].classList.add('caido'); }
	if (!ev.length) { fall(); return; }
	arena.querySelectorAll('.golpe-recebido').forEach(function (x) { x.style.visibility = 'hidden'; });
	var life = { a: bar('a'), b: bar('b') };
	ev.forEach(function (x) { // volta as barras para antes do turno
		var t = x.type === 'cura' ? x.who : (x.who === 'a' ? 'b' : 'a');
		life[t].hp += x.type === 'cura' ? -x.value : x.value;
	});
	function draw(w) { life[w].el.style.width = Math.max(0, Math.min(100, life[w].hp / life[w].max * 100)) + '%'; }
	['a', 'b'].forEach(function (w) { draw(w); life[w].el.style.transition = 'width .35s'; });
	function number(w, text, cls) {
		var n = document.createElement('span');
		n.className = 'numero ' + cls;
		n.textContent = text;
		side[w].querySelector('.retrato').appendChild(n);
		n.animate([{ opacity: 0, transform: 'translateY(16px) scale(.6)' }, { opacity: 1, transform: 'translateY(0) scale(1.15)', offset: .2 }, { opacity: 1, transform: 'translateY(-10px)', offset: .7 }, { opacity: 0, transform: 'translateY(-34px)' }], { duration: 1000, easing: 'ease-out' }).onfinish = function () { n.remove(); };
	}
	ev.forEach(function (x, i) {
		setTimeout(function () {
			var w = x.who, t = w === 'a' ? 'b' : 'a', dir = w === 'a' ? 1 : -1;
			if (x.type === 'cura') {
				life[w].hp += x.value; draw(w); number(w, '+' + x.value, 'cura');
				side[w].querySelector('.retrato').animate([{ boxShadow: '0 0 0 0 #7cc08a' }, { boxShadow: '0 0 0 12px rgba(124,192,138,0)' }], { duration: 700 });
				return;
			}
			var heavy = x.act === 'pesado', quick = x.act === 'rapido';
			side[w].animate([{ transform: 'none' }, { transform: 'translateX(' + -14 * dir + 'px) rotate(' + -2 * dir + 'deg)', offset: .3 }, { transform: 'translateX(' + (heavy ? 64 : 44) * dir + 'px) rotate(' + 4 * dir + 'deg)', offset: .5 }, { transform: 'none' }], { duration: heavy ? 620 : (quick ? 340 : 460), easing: 'ease-in-out' });
			setTimeout(function () {
				if (x.type === 'erro') {
					number(t, 'Errou', 'nada');
					side[t].animate([{ transform: 'none' }, { transform: 'translateX(' + 22 * dir + 'px)' }, { transform: 'none' }], { duration: 360 });
					return;
				}
				life[t].hp -= x.value; draw(t); number(t, '-' + x.value, x.type === 'bloqueio' ? 'nada' : '');
				side[t].animate([0, -9, 8, -6, 4, 0].map(function (d) { return { transform: 'translateX(' + d * (heavy ? 1.6 : 1) + 'px)' }; }), { duration: 340 });
				side[t].querySelector('.retrato img').animate([{ filter: 'brightness(2.2) saturate(.4)' }, { filter: 'none' }], { duration: 320 });
				if (x.type !== 'bloqueio') {
					var s = document.createElement('div');
					s.innerHTML = '<svg class="corte" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M82 12Q52 42 16 88"/>' + (heavy ? '<path d="M92 32Q64 56 34 94"/>' : '') + '</svg>';
					s = side[t].querySelector('.retrato').appendChild(s.firstChild);
					s.querySelectorAll('path').forEach(function (p) { p.animate([{ strokeDashoffset: 160, opacity: 1 }, { strokeDashoffset: 0, opacity: 1, offset: .5 }, { strokeDashoffset: 0, opacity: 0 }], { duration: 420, fill: 'forwards' }); });
					setTimeout(function () { s.remove(); }, 450);
				}
			}, heavy ? 300 : (quick ? 160 : 220));
		}, 150 + i * 620);
	});
	setTimeout(fall, 300 + ev.length * 620);
});
