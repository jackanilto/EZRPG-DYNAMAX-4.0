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
		inv.querySelectorAll('a.quadro').forEach(function (c) { c.classList.toggle('ativo', c === cell); });
		details.forEach(function (d) { d.hidden = d.dataset.item !== cell.dataset.item; });
		tip.hidden = true;
		inv.querySelector('.detalhes').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
	}
	function act(cell) {
		var b = inv.querySelector('.detalhe[data-item="' + cell.dataset.item + '"] button');
		if (b && !b.disabled) b.click();
	}
	inv.querySelectorAll('a.quadro').forEach(function (c) {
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
