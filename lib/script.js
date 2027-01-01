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
