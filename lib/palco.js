/*
 * Palco da luta: personagens de corpo inteiro em Canvas, sem biblioteca externa.
 *
 * O servidor decide tudo. Aqui só se mostra o que já aconteceu (data-eventos) e
 * se envia o próximo golpe sem recarregar a página. Sem JavaScript, ou com
 * "reduzir movimento" ligado no aparelho, a luta continua igual, em retratos.
 *
 * Para criar um corpo novo: acrescente em BODIES, aqui, e em MONSTER_BODIES, em
 * lib/battle_view.php.
 */
(function () {
'use strict';
var H = 420, GROUND = 352, TAU = Math.PI * 2, MAX_DT = 50;
var TIER = { 0: null, 1: ['#a8713f', '#6e4522'], 2: ['#b9c7d0', '#6f808c'], 3: ['#e8ba48', '#96661a'] };
var rnd = function (a, b) { return a + Math.random() * (b - a); };
var mix = function (a, b, t) { return a + (b - a) * t; };
var ease = { io: function (t) { return t * t * (3 - 2 * t); }, out: function (t) { return 1 - (1 - t) * (1 - t); }, in: function (t) { return t * t; }, lin: function (t) { return t; } };

/* ---------- Poses. Ângulos em radianos: 0 é para baixo, positivo é para a frente. ---------- */
var POSE = {
	idle:   { lean: .06, head: 0, af: [.35, .75], ab: [.1, .55], lf: [.24, -.14], lb: [-.26, -.16], w: 1.35, down: 0 },
	guard:  { lean: -.06, head: .05, af: [.1, 1.3], ab: [1.25, .75], lf: [.42, -.5], lb: [-.4, -.3], w: 1.5, down: 8 },
	wind:   { lean: -.26, head: .1, af: [2.5, .5], ab: [.7, .5], lf: [.3, -.3], lb: [-.5, -.3], w: .9, down: 5 },
	strike: { lean: .42, head: -.1, af: [.95, .05], ab: [-.6, .5], lf: [.75, -.45], lb: [-.7, -.15], w: .35, down: 9 },
	thrust: { lean: .3, head: 0, af: [1.5, .02], ab: [-.8, .7], lf: [.85, -.5], lb: [-.75, -.1], w: .05, down: 9 },
	hurt:   { lean: -.42, head: -.35, af: [-.35, .4], ab: [-.7, .4], lf: [.5, -.25], lb: [-.1, -.4], w: .6, down: 4 },
	heal:   { lean: -.12, head: -.25, af: [2.4, .25], ab: [2.2, .25], lf: [.14, -.06], lb: [-.14, -.06], w: 1.2, down: 0 },
	win:    { lean: -.06, head: -.15, af: [2.85, .1], ab: [.15, .5], lf: [.18, -.08], lb: [-.18, -.08], w: .25, down: 0 },
	lie:    { lean: 0, head: .9, af: [0, 0], ab: [0, 0], lf: [1.5, .25], lb: [1.5, .25], w: 0, down: 0 },
	dead:   { lean: -.1, head: -.3, af: [-.5, .2], ab: [-1, .2], lf: [.2, -.2], lb: [-.1, -.3], w: .4, down: 0 }
};
function blend(a, b, t) {
	var o = {}, k;
	for (k in a) o[k] = Array.isArray(a[k]) ? [mix(a[k][0], b[k][0], t), mix(a[k][1], b[k][1], t)] : mix(a[k], b[k], t);
	return o;
}

/* ---------- Traços básicos ---------- */
var c; // contexto em uso
function shape(d, fill, line, w) { var p = new Path2D(d); if (fill) { c.fillStyle = fill; c.fill(p); } if (line) { c.strokeStyle = line; c.lineWidth = w || 2; c.lineCap = c.lineJoin = 'round'; c.stroke(p); } }
function dot(x, y, r, col) { c.fillStyle = col; c.beginPath(); c.arc(x, y, r, 0, TAU); c.fill(); }
function glow(x, y, r, col, a) { var g = c.createRadialGradient(x, y, 0, x, y, r); g.addColorStop(0, col); g.addColorStop(1, 'rgba(0,0,0,0)'); c.save(); c.globalAlpha *= a === undefined ? 1 : a; c.globalCompositeOperation = 'lighter'; c.fillStyle = g; c.fillRect(x - r, y - r, r * 2, r * 2); c.restore(); }
/** Membro que afina da raiz para a ponta, desenhado para baixo. */
function limb(len, w1, w2, col) {
	c.fillStyle = col; c.beginPath(); c.arc(0, 0, w1, Math.PI, 0); c.lineTo(w2, len); c.arc(0, len, w2, 0, Math.PI); c.closePath(); c.fill();
}
function at(x, y, r, fn) { c.save(); c.translate(x, y); if (r) c.rotate(r); fn(); c.restore(); }
function tip(a, x, y) { var m = c.getTransform(); a.tip = [m.a * x + m.c * y + m.e, m.b * x + m.d * y + m.f]; }

/* ---------- Bípede: serve para o herói e para a maioria dos monstros ---------- */
function biped(a, p, t) {
	var b = a.body, k = b.k || 1, hip = -(b.leg * 2) + p.down * k, breathe = Math.sin(t * .0024 + a.seed) * 1.6;
	var arm = function (q, back) {
		at(back ? -b.chest * .55 : b.chest * .5, hip - b.torso + 7 + breathe, 0, function () {
			c.rotate(-q[0]); limb(b.arm, b.armW, b.armW * .8, back ? b.dark : b.sleeve || b.skin);
			at(0, b.arm, -q[1], function () {
				limb(b.fore, b.armW * .85, b.armW * .6, back ? b.dark : b.skin);
				at(0, b.fore, 0, function () {
					if (b.hand) b.hand(back, a); else dot(0, 2, b.armW * .85, back ? b.dark : b.glove || b.skin);
					if (!back) { c.rotate(-p.w); if (b.weapon) b.weapon(a, t); else tip(a, 0, 12); } else if (b.off) { c.rotate(q[0] + q[1] - p.lean); b.off(a); }
				});
			});
		});
	};
	var leg = function (q, back) {
		at(back ? -b.chest * .28 : b.chest * .26, hip, -q[0], function () {
			limb(b.leg, b.legW, b.legW * .75, back ? b.legDark : b.legCol);
			at(0, b.leg, -q[1], function () {
				limb(b.leg - 7, b.legW * .76, b.legW * .58, back ? b.legDark : b.shin || b.legCol);
				at(0, b.leg - 6, q[0] + q[1], function () { if (b.foot) b.foot(back); else { c.fillStyle = back ? b.legDark : b.boot || b.legCol; c.beginPath(); c.moveTo(-8, -6); c.lineTo(7, -6); c.quadraticCurveTo(19, 0, 18, 7); c.lineTo(-8, 7); c.fill(); } });
			});
		});
	};
	var lean = function (fn) { at(0, hip, p.lean, function () { c.translate(0, -hip); fn(); }); };
	lean(function () { if (b.behind) at(0, hip - b.torso, 0, function () { b.behind(a, t, p); }); arm(p.ab, true); });
	if (!b.robe) { leg(p.lb, true); leg(p.lf, false); }
	lean(function () {
		at(0, hip, 0, function () { b.trunk(a, t, breathe); });
		at(b.headX || 2, hip - b.torso + 2 + breathe, p.head - p.lean * .6, function () { b.head(a, t); });
		arm(p.af, false);
		if (b.over) at(0, hip - b.torso, 0, function () { b.over(a, t); });
	});
}
/** Tronco padrão, do quadril (0) para cima. */
function trunk(w1, w2, h, col, dark) {
	return function (a, t, br) {
		c.fillStyle = col; c.beginPath(); c.moveTo(-w2, 5); c.quadraticCurveTo(-w1 - 5, -h * .55, -w1, -h + br); c.quadraticCurveTo(0, -h - 11 + br, w1, -h + br); c.quadraticCurveTo(w1 + 5, -h * .55, w2, 5); c.closePath(); c.fill();
		c.fillStyle = dark; c.globalAlpha *= .55; c.beginPath(); c.moveTo(-w2, 5); c.quadraticCurveTo(-w1 - 5, -h * .55, -w1, -h + br); c.quadraticCurveTo(-w1 * .2, -h * .5, -w2 * .1, 5); c.closePath(); c.fill(); c.globalAlpha /= .55;
	};
}
function fur(w, h, col, n) { // pontas de pelo nos dois lados do tronco
	c.fillStyle = col;
	for (var i = 0; i < n; i++) { var y = -h + i * h / n; c.beginPath(); c.moveTo(-w + 4, y - 4); c.lineTo(-w - 10, y + 12); c.lineTo(-w + 6, y + 13); c.fill(); c.beginPath(); c.moveTo(w - 4, y - 4); c.lineTo(w + 8, y + 13); c.lineTo(w - 6, y + 13); c.fill(); }
}
function claws(col, nail, r) { return function (back) { dot(0, 3, r, col); c.fillStyle = nail; for (var i = -1; i < 2; i++) { c.beginPath(); c.moveTo(i * r * .6 - 2.5, r * .6); c.lineTo(i * r * .7, r + 13); c.lineTo(i * r * .6 + 2.5, r * .6); c.fill(); } }; }

/* ---------- Quadrúpede ---------- */
function beast(a, p, t) {
	var b = a.body, br = Math.sin(t * .0024 + a.seed) * 1.5, y0 = -b.leg * 2 - 6 + p.down * .6, gal = a.run ? Math.sin(t * .022) : 0;
	var leg = function (x, q, back, off) {
		at(x, y0 + 8, -(q[0] * .7 + gal * off), function () { limb(b.leg, b.legW, b.legW * .66, back ? b.dark : b.skin); at(0, b.leg, -(q[1] * .9 - gal * off * .5), function () { limb(b.leg - 2, b.legW * .62, b.legW * .5, back ? b.dark : b.skin); shape('M-8 ' + (b.leg - 4) + 'h15l4 11h-20z', b.hoof); }); });
	};
	at(-b.len * .5, -b.leg * 2, p.lean * 1.15, function () { // empina apoiado nas patas de trás
		c.translate(b.len * .5, b.leg * 2);
		b.tail(a, t, y0);
		leg(-b.len * .42, p.lb, true, .9); leg(b.len * .36, p.lb, true, -.9);
		c.fillStyle = b.skin; c.beginPath(); c.moveTo(-b.len * .56, y0 - 4); c.quadraticCurveTo(-b.len * .55, y0 - b.h + br, -b.len * .1, y0 - b.h * .86 + br); c.quadraticCurveTo(b.len * .3, y0 - b.h * 1.05 + br, b.len * .55, y0 - b.h * .7 + br); c.quadraticCurveTo(b.len * .62, y0 + 14, b.len * .2, y0 + 14); c.quadraticCurveTo(-b.len * .2, y0 + 8, -b.len * .4, y0 + 16); c.quadraticCurveTo(-b.len * .58, y0 + 14, -b.len * .56, y0 - 4); c.fill();
		if (b.coat) b.coat(a, t, y0);
		leg(-b.len * .36, p.lf, false, -.9); leg(b.len * .44, p.lf, false, .9);
		at(b.len * .46, y0 - b.h * .62 + br, p.head * .6 - p.lean * .5, function () { b.head(a, t); });
	});
}

/* ---------- Ave: fica no ar ---------- */
function bird(a, p, t) {
	var b = a.body, f = Math.sin(t * (a.run ? .02 : .0075) + a.seed), y = -118 + Math.sin(t * .0026) * 8 + p.down * 2;
	if (a.fallen) { f = -.6; y = -26; }
	var wing = function (back) {
		at(back ? 6 : -6, y - 10, 0, function () {
			c.rotate(-.25 - f * .55); c.scale(back ? .86 : 1, .55 + Math.abs(f + .35) * .5 * (f < -.35 ? -1 : 1));
			var cs = back ? ['#7a1f12', '#a3331a', '#c9502a'] : ['#b5351a', '#e2621f', '#ffb648'];
			[[142, 34, 0], [122, 22, 1], [92, 12, 2]].forEach(function (w) { c.fillStyle = cs[w[2]]; c.beginPath(); c.moveTo(4, 4); c.quadraticCurveTo(-w[0] * .35, -w[0] * .85, -w[0], -w[0] * .62); for (var i = 0; i < 6; i++) c.lineTo(-w[0] * (.93 - i * .15), -w[0] * (.32 - i * .06) + w[1]), c.lineTo(-w[0] * (.84 - i * .15), -w[0] * (.42 - i * .075)); c.lineTo(10, 16); c.fill(); });
		});
	};
	glow(0, y, 130, 'rgba(255,120,40,.42)');
	at(0, y, p.lean * 1.3, function () {
		c.translate(0, -y); wing(true);
		at(-34, y + 14, .5 + Math.sin(t * .005) * .08, function () { ['#8a2414', '#d9531f', '#ffb648'].forEach(function (k, i) { shape('M0 -8Q-50 ' + (-14 + i * 10) + ' ' + (-98 + i * 14) + ' ' + (4 + i * 12) + 'Q-46 ' + (6 + i * 9) + ' 2 12z', k); }); });
		shape('M-40 ' + (y + 8) + 'Q-26 ' + (y - 34) + ' 20 ' + (y - 34) + 'Q48 ' + (y - 24) + ' 38 ' + (y + 6) + 'Q20 ' + (y + 34) + ' -40 ' + (y + 8) + 'z', '#a52d18'); shape('M4 ' + (y + 20) + 'Q36 ' + (y + 14) + ' 38 ' + (y - 14) + 'Q22 ' + (y + 2) + ' 4 ' + (y + 20) + 'z', '#e2621f');
		[0, 14].forEach(function (x) { shape('M' + (-6 + x) + ' ' + (y + 18) + 'l4 20M' + (-2 + x) + ' ' + (y + 38) + 'l10 6M' + (-2 + x) + ' ' + (y + 38) + 'l-2 9M' + (-2 + x) + ' ' + (y + 38) + 'l5 9', null, '#e0a63a', 4); });
		at(32, y - 26, p.head - p.lean * .7, function () {
			shape('M-20 10Q-14 -30 10 -34Q34 -34 34 -14Q20 8 -6 16z', '#c23c1c'); shape('M-4 -28Q-24 -44 -40 -42Q-28 -34 -24 -26Q-40 -30 -50 -24Q-30 -20 -16 -10z', '#ffb648');
			shape('M28 -26Q56 -24 54 2Q50 -8 30 -8z', '#f2c04a'); shape('M30 -8Q46 -8 46 0Q38 0 28 -4z', '#b9832a'); shape('M12 -24l14 4', null, '#3a0f08', 4); glow(20, -17, 15, '#ffdd55'); dot(20, -17, 3.6, '#fff1a8'); tip(a, 54, 2);
		});
		wing(false);
	});
	if (Math.random() < .5 && !a.fallen) spark(a.x + rnd(-60, 30) * a.face, GROUND + y * a.k + rnd(-40, 40), 1, 'ember');
}

/* ---------- Corpos dos monstros ---------- */
var eye = function (x, y, col, r) { glow(x, y, (r || 3) * 5, col); dot(x, y, r || 3, '#fff3d0'); };
var BODIES = {
	morto_vivo: { k: 1.1, draw: biped, place: 'cripta', leg: 36, torso: 56, chest: 19, arm: 31, fore: 30, armW: 7.5, legW: 9.5, skin: '#93a89c', dark: '#5b6b66', sleeve: '#4d5a66', legCol: '#3f4a55', legDark: '#2b333c', shin: '#8a9c91', boot: '#7d8f86', headX: 6,
		idle: { af: [1.25, .25], ab: [1.05, .3], lean: .2, head: .12 }, hand: claws('#93a89c', '#39443f', 6),
		trunk: function (a, t, b) { trunk(21, 15, 56, '#55636f', '#2b343d')(a, t, b); shape('M-4 -44l12 4-2 9 9 5-7 12-12-5z', '#93a89c'); shape('M0 -36h10M-1 -30h11M1 -24h8', null, '#4c5a54', 2.4); shape('M-16 2l5 13 6-11 7 14 5-13 8 8 1-13z', '#3f4a55'); },
		head: function (a, t) { shape('M-6 6h13v-12h-13z', '#7d9187'); shape('M-17 -18Q-18 -46 6 -46Q25 -44 24 -24Q24 -12 18 -2L4 2Q-12 -2 -17 -18z', '#a3b8ab'); shape('M-17 -24Q-26 -34 -18 -46Q-6 -54 4 -46Q-10 -40 -10 -26z', '#5d6c66'); shape('M6 -10l16 -1-3 11-13 2z', '#2a1a1a'); shape('M8 -10v5M13 -10v5M18 -10v4', null, '#e6dfc4', 3); eye(14, -24, '#ffb347', 3.4); shape('M7 -31l14 3', null, '#4c5a54', 3); dot(-4, -38, 4, '#7c4a42'); } },
	lobisomem: { k: 1.16, draw: biped, place: 'floresta', leg: 36, torso: 60, chest: 24, arm: 35, fore: 34, armW: 10, legW: 13, skin: '#46526a', dark: '#262e40', legCol: '#3d4860', legDark: '#222a3b', headX: 14,
		idle: { lean: .34, head: -.1, af: [.55, .8], ab: [.3, .8], lf: [.5, -.8], lb: [-.15, -.75], down: 9 }, hand: claws('#37425a', '#e8e2d0', 9),
		behind: function (a, t) { at(-18, 54, Math.sin(t * .004) * .16, function () { shape('M0 0Q-38 -8 -54 20Q-30 16 2 14z', '#2f394e'); }); },
		trunk: function (a, t, b) { fur(25, 58, '#2f394e', 5); trunk(29, 17, 60, '#46526a', '#222a3b')(a, t, b); shape('M6 -44Q22 -34 14 -8Q4 -16 6 -44z', '#6b7891'); },
		head: function (a, t) { shape('M-22 10Q-34 -10 -22 -30L-8 -24 6 6z', '#2f394e'); shape('M-16 -24L-20 -50 0 -34zM-2 -32L2 -56 14 -30z', '#39445c'); shape('M-20 -8Q-18 -36 8 -35Q24 -33 30 -22L48 -14Q50 -7 42 -5L16 4Q-10 10 -20 -8z', '#4f5c76'); shape('M20 -2L44 -4 36 6Q24 9 16 5z', '#2a1216'); shape('M26 -4l3 8 3-8zM34 -5l3 7 3-7zM22 6l3-6 3 6z', '#f4efe0'); dot(47, -12, 4, '#14181f'); shape('M10 -26l14 5', null, '#1b2130', 4); eye(18, -19, '#ff4a2a', 3.4); } },
	guardiao: { k: 1.3, draw: biped, place: 'floresta', leg: 32, torso: 62, chest: 29, arm: 36, fore: 38, armW: 12, legW: 15, skin: '#7b7350', dark: '#47432f', legCol: '#6a6345', legDark: '#3d3a29', headX: 4,
		hand: function (b) { var k = b ? '#47432f' : '#7b7350'; shape('M-12 -2Q-16 14 -10 22M-3 2Q-4 18 0 27M6 0Q12 12 12 23', null, k, 7); },
		foot: function (b) { shape('M-16 8Q-10 -8 0 -8Q12 -8 22 8M0 -6L2 9', null, b ? '#3d3a29' : '#6a6345', 7); },
		behind: function (a, t) { var w = Math.sin(t * .0016) * .04; at(0, 0, w, function () { shape('M-12 2Q-34 -24 -62 -30M-30 -18Q-34 -44 -52 -58M-14 0Q-20 -40 -8 -66M14 0Q34 -28 54 -34M34 -24Q34 -50 48 -62', null, '#5b5439', 7); [[-62, -32], [-52, -60], [-8, -70], [54, -36], [48, -64], [-36, -40]].forEach(function (q, i) { dot(q[0], q[1], 13 + i % 3 * 3, i % 2 ? '#5f7a3a' : '#486230'); }); }); },
		trunk: function (a, t, b) { trunk(34, 21, 62, '#7b7350', '#47432f')(a, t, b); shape('M-20 -50Q-10 -28 -14 0M-4 -56Q4 -30 0 2M14 -54Q20 -30 14 0', null, '#575036', 4); shape('M-34 -54Q-22 -66 -8 -58Q-16 -46 -30 -44zM12 -60Q28 -66 36 -52Q24 -44 14 -50z', '#5f7a3a'); glow(4, -32, 20, 'rgba(150,255,120,.5)'); },
		head: function (a, t) { shape('M-16 -12Q-20 -46 4 -48Q26 -46 22 -18L14 -2 10 8 -4 6z', '#d9d6c4'); shape('M-14 -36Q0 -56 20 -38Q4 -44 -14 -36z', '#5f7a3a'); shape('M6 -26l10 -2 2 9-9 3zM-9 -24l8 -2 1 9-7 1z', '#1f2017'); shape('M0 -8h14M3 -12v9M8 -12v9M12 -12v8', null, '#55523f', 2); eye(12, -22, '#9dff7a', 2.6); eye(-4, -21, '#9dff7a', 2); } },
	minotauro: { k: 1.3, draw: biped, place: 'ruinas', leg: 35, torso: 62, chest: 29, arm: 34, fore: 32, armW: 12.5, legW: 14, skin: '#96502f', dark: '#552a1a', legCol: '#5a3020', legDark: '#35190f', headX: 9,
		idle: { lean: .14 }, foot: function (b) { shape('M-9 -7h16l8 14h-26z', b ? '#171010' : '#241815'); },
		trunk: function (a, t, b) { trunk(35, 20, 62, '#96502f', '#552a1a')(a, t, b); shape('M6 -50Q24 -46 20 -32Q8 -30 2 -38zM2 -28h16M2 -19h14M3 -10h12', null, '#6e361f', 3); shape('M-22 -2h44l4 24-14-5-9 11-9-10-14 5z', '#3b2b22'); shape('M-23 -6h46v9h-46z', '#c08a3a'); dot(2, -1, 6, '#ffd27a'); },
		head: function (a, t) { shape('M-26 12Q-32 -18 -12 -36L8 -28 8 10z', '#3a1d13'); shape('M-10 -28Q-34 -34 -38 -60Q-24 -46 -4 -42zM10 -34Q30 -38 38 -62Q44 -36 18 -24z', '#e8d8b4'); shape('M-38 -60l7 11-9 4zM38 -62l2 14-9 1z', '#8a7448'); shape('M-16 -14Q-16 -42 6 -42Q24 -40 28 -18L36 -6Q36 8 20 8Q-10 10 -16 -14z', '#a65a36'); shape('M18 -10Q40 -10 37 4Q28 12 16 8z', '#c98a68'); dot(31, -3, 2.6, '#3a1710'); shape('M26 6q5 7 9 0', null, '#e0b23a', 3); shape('M8 -28l16 6', null, '#3a1710', 5); eye(18, -19, '#ff5a2a', 3.2); },
		weapon: function (a) { shape('M-4 -32h8V82h-8z', '#6b4225'); shape('M4 46Q44 36 48 64Q44 92 4 84zM-4 46Q-34 40 -38 64Q-34 88 -4 84z', '#9fb0ba'); shape('M48 64Q44 92 4 84Q38 82 48 64zM-38 64Q-34 88 -4 84Q-30 82 -38 64z', '#e6eef2'); tip(a, 26, 74); } },
	fera_neve: { k: 1.3, draw: biped, place: 'neve', leg: 33, torso: 62, chest: 29, arm: 38, fore: 38, armW: 13, legW: 15, skin: '#dbe4ee', dark: '#8d9db2', legCol: '#c9d4e2', legDark: '#7f8fa5', headX: 15,
		idle: { lean: .38, head: -.2, af: [.5, .5], ab: [.25, .6], lf: [.42, -.6], lb: [-.2, -.5], down: 7 }, hand: claws('#3a3f55', '#1a1d29', 11),
		trunk: function (a, t, b) { fur(31, 62, '#f2f6fb', 6); trunk(35, 21, 62, '#dbe4ee', '#8d9db2')(a, t, b); shape('M4 -46Q24 -36 18 -8Q2 -16 4 -46z', '#4a4358'); glow(13, -28, 26, 'rgba(255,140,50,.8)'); shape('M9 -40l7 9-5 7 6 9', null, '#ffb04a', 3); },
		head: function (a, t) { c.fillStyle = '#f5f8fc'; for (var i = 0; i < 8; i++) at(-6, -18, -2.5 + i * .33, function () { shape('M-6 0L0 -46 7 0z', i % 2 ? '#f5f8fc' : '#cbd7e6'); }); shape('M-16 -8Q-14 -36 10 -36Q28 -34 34 -18L40 -6Q38 6 20 8Q-10 10 -16 -8z', '#5a5570'); shape('M12 -4L40 -6 34 8Q20 12 10 6z', '#26131a'); shape('M16 -4l3 9 4-9zM26 -5l3 8 4-8zM20 10l3-7 3 7zM30 8l2-6 3 5z', '#fff'); shape('M8 -28l16 6', null, '#2b2638', 5); eye(18, -20, '#ff8a2c', 3.8); } },
	aguia: { k: 1.16, draw: bird, place: 'vulcao', dive: true },
	caveira: { k: 1.24, draw: biped, place: 'cripta', leg: 38, torso: 58, chest: 20, arm: 37, fore: 37, armW: 5.5, legW: 6, skin: '#cfd2bd', dark: '#7f8578', legCol: '#b9bda8', legDark: '#6c7167', headX: 9,
		idle: { lean: .24, af: [.75, .8], ab: [.5, .8] }, hand: claws('#cfd2bd', '#f0efdd', 6),
		behind: function (a, t) { for (var i = 0; i < 5; i++) at(-10, 8 + i * 9, Math.sin(t * .003 + i) * .09, function () { shape('M0 0Q-' + (34 + i * 3) + ' -' + (34 - i * 5) + ' -' + (54 - i * 3) + ' ' + (4 + i * 5), null, '#8f9585', 5); }); shape('M-14 2Q-36 60 -26 ' + (112 + Math.sin(t * .003) * 5) + 'L-10 96 2 114 14 92 14 10z', 'rgba(22,58,66,.9)'); },
		trunk: function (a, t, b) { shape('M0 4V-56', null, '#b9bda8', 8); for (var i = 0; i < 5; i++) shape('M-19 ' + (-52 + i * 9) + 'Q2 ' + (-40 + i * 9) + ' 19 ' + (-52 + i * 9), null, i % 2 ? '#cfd2bd' : '#b9bda8', 4.5); glow(1, -34, 24, 'rgba(70,230,230,.75)'); shape('M-14 2Q0 -8 14 2L8 12H-8z', '#cfd2bd'); },
		head: function (a, t) { shape('M-18 -20Q-20 -52 8 -52Q32 -48 28 -24L24 -12H-8z', '#dfe0cd'); shape('M-6 -10h30l-3 20Q8 18 -4 8z', '#150f12'); shape('M-4 -11h28M-1 9Q8 15 20 9', null, '#dfe0cd', 4); shape('M0 -10l2 11 3-11zM8 -10l2 13 3-13zM16 -10l2 11 3-11zM4 11l2-8 3 8zM12 12l2-9 3 8z', '#f4eed2'); shape('M8 -34l15 -3 2 14-13 3zM-10 -32l10 -2 2 13-9 1z', '#0d1416'); eye(17, -28, '#4de8e8', 3.2); eye(-4, -26, '#4de8e8', 2.4); } },
	unicornio: { k: 1.3, draw: beast, place: 'floresta', charge: true, len: 118, h: 50, leg: 33, legW: 9, skin: '#3f8f88', dark: '#24585a', hoof: '#e3b341',
		tail: function (a, t, y) { at(-64, y - 20, Math.sin(t * .003) * .1, function () { ['#a84a78', '#e07aa6', '#f5b3cb'].forEach(function (k, i) { shape('M0 0Q-44 ' + (-22 + i * 9) + ' -58 ' + (44 - i * 5) + 'Q-' + (30 - i * 5) + ' 16 2 12z', k); }); }); },
		coat: function (a, t, y) { shape('M-40 ' + (y - 26) + 'Q0 ' + (y - 44) + ' 40 ' + (y - 34), null, '#6cc4b6', 4); [[-22, -8], [-4, -16], [16, -6], [-38, -14], [34, -18]].forEach(function (q) { dot(q[0], y + q[1], 3, '#a7ece0'); }); },
		head: function (a, t) { var w = Math.sin(t * .003) * 5; shape('M-16 12Q-4 -38 22 -58L42 -44Q28 -16 18 16z', '#3f8f88'); ['#a84a78', '#e07aa6', '#f5b3cb'].forEach(function (k, i) { shape('M20 -66Q-' + (24 - i * 8) + ' -56 -' + (34 - i * 9) + ' ' + (-8 + w) + 'Q-' + (18 - i * 7) + ' -22 -' + (20 - i * 8) + ' ' + (12 + w) + 'Q-2 -20 24 -50z', k); }); shape('M16 -62Q30 -74 46 -58L70 -38Q74 -26 62 -24L34 -36z', '#4da79d'); shape('M18 -60l-4 -16 14 10z', '#3f8f88'); shape('M34 -66L50 -104 46 -60z', '#f0e2b8'); shape('M36 -72l9 3M40 -82l7 3M44 -92l5 2', null, '#b9944a', 2.4); glow(50, -102, 22, 'rgba(255,220,140,.8)'); dot(64, -32, 2.3, '#16393b'); eye(44, -52, '#ffc4e0', 3); tip(a, 50, -104); } },
	carneiro: { k: 1.36, draw: beast, place: 'abismo', charge: true, len: 112, h: 62, leg: 28, legW: 12, skin: '#6b5577', dark: '#3b2e46', hoof: '#1d1724',
		tail: function (a, t, y) { dot(-62, y - 20, 13, '#8d76a0'); },
		coat: function (a, t, y) { for (var i = 0; i < 13; i++) dot(-52 + i * 8.6, y - 34 - Math.sin(i * .5) * 11, 17, i % 2 ? '#8d76a0' : '#a48cb8'); for (i = 0; i < 9; i++) dot(-46 + i * 11, y - 8, 15, i % 2 ? '#7a648c' : '#8d76a0'); },
		head: function (a, t) { for (var i = 0; i < 6; i++) dot(-8 + i * 3, 6 - i * 9, 19, i % 2 ? '#a48cb8' : '#8d76a0'); shape('M4 -44Q22 -58 38 -44L54 -12Q54 4 40 4Q20 2 10 -14z', '#5a4666'); dot(48, -6, 2.6, '#1d1724'); shape('M30 -38l14 9', null, '#251b2e', 5); eye(37, -28, '#c77dff', 3.8); c.strokeStyle = '#d8c7a0'; c.lineWidth = 12; c.lineCap = 'round'; c.beginPath(); c.arc(6, -28, 20, -1.3, 2.9, true); c.stroke(); c.lineWidth = 8; c.beginPath(); c.arc(9, -24, 11, 2.9, -.6, true); c.stroke(); shape('M-12 -38l8 5M-15 -26l9 1M-9 -14l8-4M2 -48l2 9', null, '#8f7c55', 3); tip(a, 40, -40); } },
	senhor_cristal: { k: 1.26, draw: biped, place: 'vulcao', orb: true, robe: true, leg: 37, torso: 60, chest: 23, arm: 31, fore: 30, armW: 9, legW: 10, skin: '#4b5140', dark: '#241d1a', sleeve: '#3a2c25', headX: 3,
		idle: { af: [.9, 1.0], ab: [.75, 1.0], lean: 0 },
		trunk: function (a, t, b) { var w = Math.sin(t * .002) * 4; shape('M-20 -4Q-40 44 -' + (42 + w) + ' 74L-22 68 -8 76 8 68 24 76 ' + (42 - w) + ' 72Q36 40 20 -4z', '#2b211d'); shape('M-4 -2Q-8 40 -2 72L12 70Q10 36 8 -2z', '#4a352a'); trunk(29, 18, 60, '#3a2c25', '#1b1412')(a, t, b); shape('M-32 -60Q-10 -74 0 -50Q12 -74 34 -58L24 -42H-22z', '#544036'); shape('M-18 -4h37v8h-37z', '#9a6a28'); },
		head: function (a, t) { shape('M-24 8Q-28 -30 -4 -44L16 -40 20 6z', '#1f1714'); shape('M-10 -32Q-36 -28 -36 -52Q-24 -40 -6 -44zM18 -36Q40 -34 42 -56Q28 -46 12 -46z', '#8d6a5c'); shape('M-13 -14Q-14 -44 6 -46Q26 -44 24 -18L14 4 2 6z', '#68704f'); shape('M-6 -44l4 -14 6 11 6 -15 4 15 8 -9 -1 15z', '#47503a'); shape('M6 -4h13M9 -7v6M14 -7v6', null, '#22261b', 2); shape('M5 -28l16 5', null, '#22261b', 5); eye(15, -20, '#ff4a2a', 3.4); eye(0, -19, '#ff4a2a', 2.4); },
		weapon: function (a, t) { var y = 16 + Math.sin(t * .004) * 3; if (!a.cast) { glow(0, y, 52, 'rgba(255,150,50,.85)'); dot(0, y, 17, '#ff9a3d'); dot(-4, y - 4, 10, '#ffd88a'); shape('M-10 ' + (y + 5) + 'l7 -9 5 7 7 -11', null, '#c9501c', 2.4); } tip(a, 0, y); } },
	rei_cinzas: { k: 1.34, draw: biped, place: 'cinzas', leg: 37, torso: 62, chest: 27, arm: 33, fore: 31, armW: 11, legW: 12.5, skin: '#3a3c47', dark: '#1a1b22', legCol: '#33353f', legDark: '#15161c', headX: 2,
		behind: function (a, t) { var w = Math.sin(t * .0026) * 7; shape('M-22 0Q-58 60 -' + (66 + w) + ' 116L-46 102 -34 118 -20 100 -6 114 10 0z', '#1d1517'); shape('M-' + (66 + w) + ' 116L-46 102 -34 118 -20 100 -6 114', null, '#ff7a2c', 3); if (Math.random() < .3) spark(a.x - 50 * a.face, GROUND - rnd(10, 90), 1, 'ember'); },
		trunk: function (a, t, b) { trunk(33, 20, 62, '#3a3c47', '#15161c')(a, t, b); shape('M0 -60V0M-22 -42Q0 -32 24 -42M-18 -20Q0 -12 20 -20', null, '#191a21', 3); var p = .75 + Math.sin(t * .005) * .25; glow(6, -36, 46, 'rgba(255,120,40,.9)', p); shape('M6 -52l8 14-3 14-5 8-6-8-2-14z', '#ffe6a8'); shape('M4 -14l-8 9 4 7M9 -16l11 8-1 8', null, '#ff9a3d', 2.6); shape('M-22 -4h44v9h-44z', '#8a5a1c'); },
		over: function () { shape('M12 2Q34 -14 42 10L36 24 14 18z', '#4b4e5b'); shape('M-12 2Q-34 -14 -42 10L-36 24 -14 18z', '#2b2d37'); shape('M30 -6l12 -20 0 22z', '#5d606d'); },
		head: function (a, t) { shape('M-16 -8Q-18 -42 4 -43Q24 -42 23 -12L16 4Q4 10 -8 4z', '#40434f'); shape('M2 -24L24 -22 22 -14 4 -15z', '#07070a'); shape('M8 -8v12M14 -8v11M20 -7v8', null, '#0d0e12', 3); shape('M-18 -34L-24 -64 -9 -48 -1 -72 9 -48 24 -64 25 -33Q4 -44 -18 -34z', '#eec04f'); shape('M-18 -34Q4 -44 25 -33L24 -27Q4 -37 -17 -28z', '#9a671b'); dot(5, -44, 4, '#c9321f'); eye(15, -19, '#ff8a2c', 3.2); },
		weapon: function (a, t) { var h = 112; glow(0, 62, 62, 'rgba(255,110,30,.5)'); shape('M-4 -24h8v26h-8z', '#3a2417'); shape('M-20 0h40v8h-40z', '#c9952f'); shape('M-8 8h16l-1 ' + (h - 26) + 'L0 ' + h + 'l-7 -18z', '#565a68'); shape('M0 10V' + (h - 10), null, '#ff9a3d', 4); if (Math.random() < .35 && a.tip) spark(a.x + rnd(20, 90) * a.face, GROUND - rnd(60, 170), 1, 'ember'); tip(a, 0, h); } }
};

/** O jogador, com as cores do que está equipado. g: { espaço: faixa }, g.tipo: machado ou espada. */
function heroBody(g, rival) {
	var col = function (s, no) { return g[s] ? TIER[g[s]] : no; }, skin = rival ? '#c98f68' : '#e2b18c';
	var body = col('peito', rival ? ['#5a4a6e', '#382d47'] : ['#7d4f38', '#4c2e20']), legs = col('pernas', ['#56483f', '#332a24']), boot = col('botas', ['#33251c', '#1f1610']), glove = col('luvas', [skin, '#a8785a']);
	return { k: 1.2, draw: biped, leg: 35, torso: 55, chest: 18, arm: 28, fore: 26, armW: 8, legW: 10, skin: body[0], dark: body[1], glove: glove[0], idle: g.escudo ? { ab: [.62, .95] } : {}, legCol: legs[0], legDark: legs[1], shin: boot[0], boot: boot[0], hero: true,
		behind: function (a, t) { if (!g.capa) return; var k = [0, ['#8a5f3b', '#5d3d23'], ['#34608f', '#20406a'], ['#a8323a', '#6b1c24']][g.capa], w = Math.sin(t * .003) * 5 + (a.run ? 26 : 0); shape('M-10 0Q-36 40 -' + (40 + w) + ' ' + (98 - w * .5) + 'Q-22 92 -4 100L10 2z', k[0]); shape('M-10 0Q-24 46 -' + (20 + w * .6) + ' ' + (95 - w * .4), null, k[1], 3); },
		trunk: function (a, t, b) { trunk(20, 14, 55, body[0], body[1])(a, t, b); if (g.peito) shape('M2 -48V-12M-10 -32Q3 -24 16 -32', null, body[1], 2.6); shape('M-15 -6h30v8h-30z', '#3b2a1e'); shape('M-1 -7h8v10h-8z', '#e3b341'); if (g.colar) { shape('M-8 -54Q4 -38 14 -54', null, '#e3b341', 2); dot(4, -44, 3.6, ['', '#8fae6a', '#4aa3e0', '#e0403c'][g.colar]); } },
		head: function () {
			shape('M-5 6h11v-12h-11z', '#bd8a68'); dot(2, -20, 17, skin); shape('M17 -21q7 4 0 8z', skin); dot(12, -21, 2.3, '#1c1410'); shape('M8 -27l8 1', null, '#5f3a22', 2.4); shape('M10 -11l6 -1', null, '#8a4a3a', 2);
			if (g.elmo) { var k = TIER[g.elmo]; shape('M10 -40Q0 -60 -18 -54 -36 -46 -32 -16 -24 -34 -8 -42z', '#c9443a', '#2c211a', 1.6); shape('M-18 -8Q-23 -42 3 -42Q20 -41 20 -26L6 -26 6 -12 -4 -2Q-16 -2 -18 -8z', k[0], '#2c211a', 2.6); shape('M-19 -28H20', null, '#2c211a', 3); }
			else shape('M-15 -6Q-25 -38 0 -40Q20 -40 19 -27Q8 -31 1 -25Q-4 -16 -6 -5Q-11 0 -15 -6z', rival ? '#1f1a22' : '#5f3a22');
		},
		off: function () { if (g.escudo) { var k = TIER[g.escudo]; shape('M-19 -22h38v25Q16 24 0 33Q-16 24 -19 3z', k[0], '#3b2a1e', 3.4); shape('M0 -20V29M-17 2H17', null, k[1], 3); dot(0, 2, 6, '#e3b341'); } },
		weapon: function (a) {
			var k = g.arma ? TIER[g.arma] : null;
			if (!k) { tip(a, 0, 10); return; }
			if (g.tipo === 'machado') { shape('M-3.500 -20h7V70h-7z', '#7a4d2b'); shape('M3 40Q34 30 37 54Q34 78 3 70z', k[0]); shape('M37 54Q34 78 3 70Q30 70 37 54z', '#fff'); tip(a, 20, 66); }
			else { shape('M-3 -16h6v18h-6z', '#5b351c'); shape('M-13 1h26v6h-26z', k[1]); shape('M-5.500 7h11v58L0 78l-5.500 -13z', k[0]); shape('M0 9V68', null, '#fff', 1.6); tip(a, 0, 78); }
			if (g.mais >= 7) glow(0, 40, 46, 'rgba(120,200,255,.55)'); // arma muito melhorada brilha
		} };
}

/* ---------- Cenários ---------- */
var PLACES = {
	floresta: { sky: ['#0f2530', '#3f5a4c'], far: '#1f3c39', mid: '#162c29', soil: ['#34452c', '#1c2818'], sun: '#cfe3b0', fx: 'leaf', kind: 'trees' },
	cripta:   { sky: ['#0b1216', '#24404a'], far: '#17292f', mid: '#101c21', soil: ['#39454a', '#1b2226'], sun: '#9fd6dc', fx: 'fog', kind: 'graves' },
	ruinas:   { sky: ['#3a2418', '#c98a4a'], far: '#6b4428', mid: '#4a2e1c', soil: ['#8a6238', '#4d341d'], sun: '#ffe0a0', fx: 'dust', kind: 'pillars' },
	neve:     { sky: ['#16263c', '#7f9ab8'], far: '#5a7391', mid: '#3b5069', soil: ['#dfe8f1', '#93a8be'], sun: '#f5faff', fx: 'snow', kind: 'peaks' },
	vulcao:   { sky: ['#180b0c', '#8a2f1a'], far: '#3a1614', mid: '#240e0e', soil: ['#3d2420', '#1b0f0e'], sun: '#ff8a3d', fx: 'ember', kind: 'peaks' },
	abismo:   { sky: ['#0e0a1c', '#4b3470'], far: '#2b1f47', mid: '#1b1430', soil: ['#3c2f55', '#1a1428'], sun: '#c9a6ff', fx: 'violet', kind: 'peaks' },
	cinzas:   { sky: ['#0d0a0c', '#7a2818'], far: '#2b1414', mid: '#190d0e', soil: ['#3a3234', '#161214'], sun: '#ff6a2a', fx: 'ember', kind: 'pillars' },
	arena:    { sky: ['#1c2733', '#c98a5a'], far: '#7a5644', mid: '#523a30', soil: ['#b08a5a', '#6b5132'], sun: '#ffe3b0', fx: 'dust', kind: 'crowd' }
};
var backdrop = document.createElement('canvas'), backKey = '';
/** Fundo desenhado uma vez só, com folga dos lados para a câmera andar. */
function paintBack(name) {
	if (backKey === name) return;
	backKey = name;
	var p = PLACES[name], keep = c, g, i, x, seed = 7, r = function () { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
	backdrop.width = 1400; backdrop.height = H; c = backdrop.getContext('2d');
	g = c.createLinearGradient(0, 0, 0, GROUND); g.addColorStop(0, p.sky[0]); g.addColorStop(1, p.sky[1]); c.fillStyle = g; c.fillRect(0, 0, 1400, H);
	glow(695, 112, 210, p.sun, .5); dot(695, 112, 32, p.sun);
	for (var lay = 0; lay < 2; lay++) {
		c.fillStyle = lay ? p.mid : p.far; var base = GROUND - 30 + lay * 26;
		if (p.kind === 'peaks' || lay === 0 && p.kind !== 'crowd') { c.beginPath(); c.moveTo(0, base + 20); for (x = 0; x <= 1400; x += 90) c.lineTo(x + r() * 40, base - (p.kind === 'peaks' ? 60 + r() * (lay ? 70 : 150) : 30 + r() * 60)), c.lineTo(x + 60, base - 20 - r() * 30); c.lineTo(1400, base + 20); c.fill(); }
		if (p.kind === 'trees') for (i = 0; i < 17; i++) { x = i * 86 + r() * 50; var s = (lay ? 1.25 : .8) + r() * .4; c.fillRect(x - 5 * s, base - 60 * s, 10 * s, 80 * s); for (var j = 0; j < 3; j++) { c.beginPath(); c.moveTo(x - (46 - j * 9) * s, base - (34 + j * 40) * s); c.lineTo(x, base - (104 + j * 40) * s); c.lineTo(x + (46 - j * 9) * s, base - (34 + j * 40) * s); c.fill(); } }
		if (p.kind === 'pillars') for (i = 0; i < 8; i++) { x = 60 + i * 180 + r() * 70; var h = (lay ? 120 : 170) + r() * 90; c.fillRect(x, base - h, 34, h + 20); c.fillRect(x - 9, base - h, 52, 14); c.fillRect(x - 7, base - 6, 48, 16); if (i % 3 === 0) c.fillRect(x, base - h - 16, 214, 18); }
		if (p.kind === 'graves' && lay) for (i = 0; i < 15; i++) { x = i * 98 + r() * 50; h = 34 + r() * 30; if (i % 3) { c.beginPath(); c.moveTo(x, base + 8); c.lineTo(x, base - h); c.arc(x + 16, base - h, 16, Math.PI, 0); c.lineTo(x + 32, base + 8); c.fill(); } else { c.fillRect(x + 11, base - h - 26, 9, h + 34); c.fillRect(x - 2, base - h - 8, 35, 9); } }
		if (p.kind === 'crowd') { c.fillRect(0, base - (lay ? 74 : 160), 1400, 200); for (i = 0; i < 70; i++) { c.fillStyle = ['#8d6a58', '#a87c5f', '#6d5148', '#94634a'][i % 4]; if (!lay) { c.beginPath(); c.arc(i * 20 + r() * 8, base - 120 + (i % 3) * 26, 9, 0, TAU); c.fill(); } } c.fillStyle = p.mid; if (lay) for (i = 0; i < 18; i++) c.fillRect(i * 80, base - 86, 42, 16); }
	}
	g = c.createLinearGradient(0, GROUND - 22, 0, H); g.addColorStop(0, p.soil[0]); g.addColorStop(1, p.soil[1]); c.fillStyle = g; c.fillRect(0, GROUND - 22, 1400, H);
	c.globalAlpha = .22; for (i = 0; i < 70; i++) { c.fillStyle = i % 2 ? '#000' : '#fff'; c.beginPath(); c.ellipse(r() * 1400, GROUND - 12 + r() * 80, 6 + r() * 26, 1.5 + r() * 2.5, 0, 0, TAU); c.fill(); }
	c = keep;
}

/* ---------- Partículas ---------- */
var parts = [];
var FX = {
	hit: ['#fff3c8', '#ffd27a', '#ff9a3d'], block: ['#ffffff', '#a8dcff', '#5fb0e8'], heal: ['#b9ffcb', '#62e08a', '#ffffff'], dust: ['#d9c7a8', '#a8957a'],
	ember: ['#ffd27a', '#ff9a3d', '#ff5a1c'], leaf: ['#7f9a4a', '#a8b85a', '#c98a3a'], snow: ['#ffffff'], fog: ['#9fc4cc'], violet: ['#c9a6ff', '#8a5fd6']
};
function spark(x, y, n, kind) {
	for (var i = 0; i < n && parts.length < 340; i++) {
		var a = rnd(0, TAU), v = rnd(.06, .42), p = { x: x, y: y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, g: .0009, life: rnd(260, 620), r: rnd(1.5, 4.5), col: FX[kind][Math.random() * FX[kind].length | 0], k: kind };
		if (kind === 'heal') { p.x += rnd(-38, 38); p.y += rnd(-10, 60); p.vx = rnd(-.01, .01); p.vy = rnd(-.14, -.05); p.g = 0; p.life = rnd(600, 1100); }
		if (kind === 'dust') { p.vx = rnd(-.2, .2); p.vy = rnd(-.1, -.01); p.g = .0001; p.r = rnd(5, 13); p.life = rnd(350, 750); }
		if (kind === 'ember') { p.vx = rnd(-.03, .03); p.vy = rnd(-.1, -.03); p.g = -.00002; p.r = rnd(1, 2.6); p.life = rnd(700, 1600); }
		p.max = p.life; parts.push(p);
	}
}
function ambient(kind, x0, w) {
	var p = { x: x0 + rnd(0, w), y: -10, vx: rnd(-.03, .01), vy: rnd(.03, .07), g: 0, r: rnd(1.5, 3), life: 7000, k: kind, col: FX[kind][Math.random() * FX[kind].length | 0] };
	if (kind === 'ember' || kind === 'violet') { p.y = H + 5; p.vy = rnd(-.09, -.03); p.r = rnd(1, 2.4); }
	if (kind === 'fog') { p.y = GROUND - rnd(0, 40); p.vy = 0; p.vx = rnd(.01, .04); p.r = rnd(40, 90); p.life = 5000; }
	if (kind === 'dust') { p.y = rnd(150, GROUND); p.vy = -.004; p.vx = rnd(.02, .05); p.r = rnd(1, 2); p.life = 5000; }
	p.max = p.life; parts.push(p);
}

/* ---------- Som, criado na hora. Começa desligado. ---------- */
var audio = null, sound = false;
try { sound = localStorage.getItem('luta-som') === '1'; } catch (e) {}
function beep(kind) {
	if (!sound) return;
	try {
		audio = audio || new (window.AudioContext || window.webkitAudioContext)();
		if (audio.state === 'suspended') audio.resume();
		var t = audio.currentTime, out = audio.createGain(), s;
		out.connect(audio.destination);
		var env = function (v, d) { out.gain.setValueAtTime(v, t); out.gain.exponentialRampToValueAtTime(.001, t + d); };
		if (kind === 'heal' || kind === 'win') {
			env(.13, .8); (kind === 'win' ? [392, 523, 659, 784] : [523, 659, 880]).forEach(function (f, i) { s = audio.createOscillator(); s.type = 'triangle'; s.frequency.value = f; s.connect(out); s.start(t + i * .09); s.stop(t + i * .09 + .3); }); return;
		}
		var len = kind === 'swing' ? .16 : .24, buf = audio.createBuffer(1, audio.sampleRate * len, audio.sampleRate), d = buf.getChannelData(0), i;
		for (i = 0; i < d.length; i++) d[i] = (Math.random() * 2 - 1) * (1 - i / d.length);
		s = audio.createBufferSource(); s.buffer = buf; var f = audio.createBiquadFilter(); f.type = kind === 'swing' ? 'bandpass' : 'lowpass'; f.frequency.value = { swing: 1400, hit: 700, heavy: 380, block: 3200 }[kind]; s.connect(f); f.connect(out); s.start(t); env(kind === 'swing' ? .1 : .4, len);
		if (kind !== 'swing') { s = audio.createOscillator(); s.type = kind === 'block' ? 'square' : 'sine'; s.frequency.setValueAtTime(kind === 'block' ? 900 : kind === 'heavy' ? 120 : 170, t); s.frequency.exponentialRampToValueAtTime(kind === 'block' ? 600 : 45, t + .2); s.connect(out); s.start(t); s.stop(t + .22); }
	} catch (e) { sound = false; }
}

/* ---------- Palco ---------- */
function Stage(canvas) {
	var ctx = canvas.getContext('2d'), ghost = document.createElement('canvas'), gx = ghost.getContext('2d');
	var S = this, cam = { x: 480, z: 1, shake: 0 }, now = 0, last = 0, stop = 0, speed = 1, tweens = [], floats = [], rings = [], shots = [], run = 0, place = 'floresta', w = 960, dpr = 1;
	S.a = S.b = null;

	function actor(body, x, face) {
		var idle = Object.assign({}, POSE.idle, body.idle || {});
		return { body: body, home: x, x: x, y: 0, face: face, k: body.k, rot: 0, seed: rnd(0, 9), pose: idle, idle: idle, flash: 0, alpha: 1, trail: [], tip: null, run: false, guard: false, fallen: false };
	}
	S.cast = function (me, foe, where) { S.a = actor(me, 300, 1); S.b = actor(foe, 660, -1); S.a.key = S.b.key = ''; place = where; paintBack(place); parts = []; for (var i = 0; i < 26; i++) { ambient(PLACES[place].fx, 100, 760); var p = parts[parts.length - 1]; if (p) { p.y = rnd(0, GROUND); p.life *= Math.random(); } } };

	/* tempo: cada espera e cada movimento pode ser cortado quando chega outro golpe */
	function tween(ms, fn, e) {
		var id = run;
		return new Promise(function (ok, no) { tweens.push({ t: 0, ms: Math.max(1, ms), fn: fn || function () {}, e: ease[e || 'io'], ok: ok, no: no, id: id }); });
	}
	function pose(a, to, ms, e) { var from = a.pose, goal = typeof to === 'string' ? (to === 'idle' ? a.idle : POSE[to]) : to; return tween(ms, function (t) { a.pose = blend(from, goal, t); }, e); }
	function move(a, x, ms, e, hop) { var x0 = a.x; return tween(ms, function (t) { a.x = mix(x0, x, t); a.y = -Math.sin(t * Math.PI) * (hop || 0); }, e); }
	function zoom(z, x, ms) { var z0 = cam.z, x0 = cam.x; return tween(ms, function (t) { cam.z = mix(z0, z, t); cam.x = mix(x0, x, t); }, 'out'); }

	S.say = function (a, text, cls) { floats.push({ x: a.x, y: GROUND - (a.body.draw === biped ? 190 : 170) * a.k / 1.2, text: text, cls: cls, t: 0 }); };
	function home(a) { return Promise.all([move(a, a.home, 230, 'io'), pose(a, a.guard ? 'guard' : 'idle', 230)]).then(function () { a.run = false; }); }

	function impact(a, t, ev) {
		var heavy = ev.act === 'pesado', mid = GROUND - 92 * t.k, x = t.x - t.face * -14;
		if (ev.type === 'erro') { S.say(t, 'Errou', 'nada'); t.pose = blend(t.pose, t.idle, .5); move(t, t.home - t.face * 46, 150, 'out', 26).then(function () { return move(t, t.home, 220); }).catch(nop); return; }
		var block = ev.type === 'bloqueio';
		S.say(t, '-' + ev.value, block ? 'bloqueio' : heavy ? 'forte' : '');
		spark(x, mid, block ? 16 : heavy ? 34 : 20, block ? 'block' : 'hit');
		rings.push({ x: x, y: mid, t: 0, col: block ? '#a8dcff' : '#fff0c0', r: heavy ? 92 : 58 });
		if (block) beep('block'); else beep(heavy ? 'heavy' : 'hit');
		if (!block) t.flash = 1;
		stop = heavy ? 110 : block ? 40 : 60; cam.shake = heavy ? 15 : block ? 4 : 7;
		if (heavy) spark(t.x, GROUND - 4, 14, 'dust');
		if (S.onhit) S.onhit(t === S.a ? 'a' : 'b', -ev.value);
		t.pose = blend(t.pose, block ? POSE.guard : POSE.hurt, .85);
		move(t, t.home - t.face * (heavy ? 44 : block ? 14 : 24), 130, 'out').then(function () { return Promise.all([move(t, t.home, 260), pose(t, t.guard ? 'guard' : 'idle', 260)]); }).catch(nop);
	}
	function nop() {}

	function act(ev) {
		var a = S[ev.who], t = S[ev.who === 'a' ? 'b' : 'a'], b = a.body, reach = t.x - a.face * ((b.hero ? 92 : 78) + (b.draw === beast ? 44 : 0) + (t.body.draw === beast ? 34 : 0));
		if (ev.type === 'guarda') { a.guard = true; return pose(a, 'guard', 160); }
		if (ev.type === 'cura') {
			a.guard = false; beep('heal'); spark(a.x, GROUND - 70, 34, 'heal'); S.say(a, '+' + ev.value, 'cura'); if (S.onhit) S.onhit(ev.who, ev.value);
			return pose(a, 'heal', 220).then(function () { spark(a.x, GROUND - 70, 16, 'heal'); return tween(320); }).then(function () { return pose(a, 'idle', 220); });
		}
		var heavy = ev.act === 'pesado', quick = ev.act === 'rapido' || ev.type === 'contra';
		if (b.orb && ev.type !== 'contra') { // ataque à distância
			var n = quick ? 1 : heavy ? 1.8 : 1.3;
			return pose(a, 'wind', heavy ? 340 : 200).then(function () {
				var from = a.x + a.face * 50, y = GROUND - 120; a.cast = true; beep('swing'); pose(a, 'thrust', 90, 'out').catch(nop);
				var s = { x: from, y: y, r: 11 * n }; shots.push(s);
				return tween(quick ? 170 : 260, function (k) { s.x = mix(from, t.x, k); s.y = mix(y, GROUND - 92 * t.k, k) - Math.sin(k * Math.PI) * 26; spark(s.x, s.y, 2, 'ember'); }, 'in').then(function () { shots.length = 0; impact(a, t, ev); return tween(200); }, function (e) { shots.length = 0; throw e; });
			}).then(function () { a.cast = false; return pose(a, 'idle', 220); });
		}
		a.run = true;
		var go;
		if (heavy) go = Promise.all([pose(a, 'wind', 260), zoom(1.1, (a.home + t.home) / 2, 260)]).then(function () { return Promise.all([move(a, reach, 250, 'in', b.dive ? -70 : 58), tween(250)]); });
		else if (quick) go = Promise.all([move(a, reach, ev.type === 'contra' ? 110 : 150, 'in'), pose(a, 'wind', 120)]);
		else go = Promise.all([move(a, reach, 230, 'in', b.dive ? -50 : 0), pose(a, 'wind', 210)]);
		return go.then(function () {
			a.run = false; a.swing = true; beep('swing');
			return pose(a, quick ? 'thrust' : 'strike', quick ? 60 : 85, 'in');
		}).then(function () { impact(a, t, ev); return tween(heavy ? 190 : 120); })
			.then(function () { a.swing = false; if (heavy) zoom(1, 480, 260).catch(nop); return home(a); });
	}

	/** Queda: o bípede tomba para trás, o quadrúpede deita e a ave despenca. t de 0 a 1. */
	function drop(a, t) { var b = a.body.draw; a.rot = b === biped ? -t * 1.5 : b === bird ? -t * .5 : t * .06; a.y = b === beast ? t * a.body.leg * 1.05 * a.k : 0; a.fallen = t > .6; }
	function fall(w) {
		var a = S[w], o = S[w === 'a' ? 'b' : 'a'];
		a.guard = o.guard = false; a.run = false;
		pose(o, 'win', 420).catch(nop);
		return Promise.all([pose(a, a.body.draw === beast ? 'lie' : 'dead', 240), tween(520, function (t) { drop(a, t); }, 'in')]).then(function () { cam.shake = 6; spark(a.x - a.face * 50, GROUND - 6, 20, 'dust'); if (w === 'b') beep('win'); return tween(260); });
	}
	/** Coloca tudo direto no estado final. */
	S.settle = function (fell) {
		run++; tweens.splice(0).forEach(function (t) { t.no('corte'); }); shots.length = 0; stop = 0; cam.x = 480; cam.z = 1;
		['a', 'b'].forEach(function (k) { var a = S[k]; a.x = a.home; a.y = 0; a.run = a.guard = a.swing = a.cast = false; a.trail = []; if (!fell) { a.rot = 0; a.fallen = false; a.pose = a.idle; } });
		if (fell) { var d = S[fell]; drop(d, 1); d.pose = d.body.draw === beast ? POSE.lie : POSE.dead; S[fell === 'a' ? 'b' : 'a'].pose = POSE.win; }
	};
	S.play = function (events, fell, fast) {
		S.settle(''); speed = fast ? 1.9 : 1;
		var p = tween(120);
		events.forEach(function (e) { p = p.then(function () { if (e.novo) S.a.guard = S.b.guard = false; if (e.who) return act(e); }); });
		return p.then(function () { if (fell) return fall(fell); ['a', 'b'].forEach(function (k) { if (S[k].guard) { S[k].guard = false; pose(S[k], 'idle', 260).catch(nop); } }); return tween(120); }).then(function () { speed = 1; return true; }, function (e) { speed = 1; if (e !== 'corte') throw e; return false; });
	};
	S.enter = function () { S.settle(''); S.a.x = 120; S.b.x = 850; S.a.run = S.b.run = true; return Promise.all([move(S.a, 300, 520, 'out'), move(S.b, 660, 520, 'out')]).then(function () { S.a.run = S.b.run = false; cam.shake = 5; }).catch(nop); };

	function drawActor(a) {
		var legs = POSE.idle;
		ctx.save(); ctx.fillStyle = 'rgba(0,0,0,.38)'; ctx.beginPath(); var sh = (a.body.draw === beast ? 78 : 42) * a.k * (1 + a.y / 260); ctx.ellipse(a.x + (a.fallen && a.body.draw === biped ? -a.face * 62 : 0), GROUND + 3, Math.max(10, a.fallen ? 84 : sh), 8, 0, 0, TAU); ctx.fill(); ctx.restore();
		var p = a.pose;
		if (a.run && a.body.draw === biped) { var q = Math.sin(now * .021); p = blend(p, p, 0); p.lf = [q * .85, -.55 + q * .3]; p.lb = [-q * .85, -.55 - q * .3]; p.lean += .16; }
		var put = function (g) { c = g; g.save(); g.translate(a.x, GROUND + a.y); g.rotate(a.rot * a.face); g.scale(a.face * a.k, a.k); a.body.draw(a, p, now); g.restore(); };
		if (a.flash > .05) { // pisca branco: desenha à parte e pinta por cima só onde há personagem
			gx.setTransform(1, 0, 0, 1, 0, 0); gx.clearRect(0, 0, ghost.width, ghost.height); gx.setTransform(ctx.getTransform()); put(gx); gx.setTransform(1, 0, 0, 1, 0, 0); gx.globalCompositeOperation = 'source-atop'; gx.fillStyle = 'rgba(255,245,225,' + a.flash * .85 + ')'; gx.fillRect(0, 0, ghost.width, ghost.height); gx.globalCompositeOperation = 'source-over';
			ctx.save(); ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.drawImage(ghost, 0, 0); ctx.restore();
		} else put(ctx);
		if (a.swing && a.tip) a.trail.push([a.tip[0], a.tip[1], 1]);
		a.trail = a.trail.filter(function (q) { return (q[2] -= .09) > 0; });
		if (a.trail.length > 1) { ctx.save(); ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.globalCompositeOperation = 'lighter'; ctx.lineCap = 'round'; for (var i = 1; i < a.trail.length; i++) { var u = a.trail[i - 1], v = a.trail[i]; ctx.strokeStyle = 'rgba(255,235,190,' + v[2] * .7 + ')'; ctx.lineWidth = 15 * dpr * v[2]; ctx.beginPath(); ctx.moveTo(u[0], u[1]); ctx.lineTo(v[0], v[1]); ctx.stroke(); } ctx.restore(); }
	}

	function frame(ts) {
		if (!canvas.isConnected) { last = 0; return requestAnimationFrame(frame); }
		requestAnimationFrame(frame);
		if (document.hidden || !S.a) { last = ts; return; }
		var dt = Math.min(MAX_DT, ts - (last || ts)) * speed; last = ts;
		now += dt;
		if (stop > 0) { stop -= dt; } else {
			tweens.slice().forEach(function (t) { if (tweens.indexOf(t) < 0) return; t.t += dt; var k = Math.min(1, t.t / t.ms); t.fn(t.e(k)); if (k >= 1) { tweens.splice(tweens.indexOf(t), 1); t.ok(); } });
		}
		var cw = canvas.clientWidth, d = Math.min(2, window.devicePixelRatio || 1);
		if (cw < 1) return;
		var ch = canvas.clientHeight; if (canvas.width !== Math.round(cw * d) || canvas.height !== Math.round(ch * d)) { canvas.width = ghost.width = Math.round(cw * d); canvas.height = ghost.height = Math.round(ch * d); }
		dpr = d; var s = Math.max(canvas.height / H, canvas.width / 1380), top = canvas.height / s - H; w = canvas.width / s; // largo demais: corta o céu, nunca o chão
		cam.shake *= Math.pow(.9, dt / 16); var sx = rnd(-1, 1) * cam.shake, sy = rnd(-1, 1) * cam.shake * .6;
		ctx.setTransform(s * cam.z, 0, 0, s * cam.z, s * (w / 2 - cam.x * cam.z + sx), s * (GROUND * (1 - cam.z) + top + sy));
		ctx.drawImage(backdrop, -220 + (cam.x - 480) * .5, 0);
		if (Math.random() < dt / ({ snow: 45, fog: 700, dust: 200 }[PLACES[place].fx] || 110) && parts.length < 300) ambient(PLACES[place].fx, 480 - w / 2, w);
		var step = stop > 0 ? 0 : dt, low = function (p) { return p.k === 'fog' || p.k === 'dust'; };
		parts = parts.filter(function (p) { p.life -= step; p.x += p.vx * step; p.y += p.vy * step; p.vy += p.g * step; return p.life > 0 && p.y < H + 20; });
		var draw = function (p) {
			if (p.k === 'fog') { var f = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r); f.addColorStop(0, 'rgba(159,196,204,' + .16 * Math.sin(p.life / p.max * Math.PI) + ')'); f.addColorStop(1, 'rgba(159,196,204,0)'); ctx.globalAlpha = 1; ctx.fillStyle = f; ctx.fillRect(p.x - p.r, p.y - p.r, p.r * 2, p.r * 2); return; }
			var a = Math.min(1, p.life / p.max * 2); ctx.globalAlpha = p.k === 'dust' ? a * .4 : a; ctx.fillStyle = p.col; ctx.beginPath(); ctx.arc(p.x, p.y, p.r * (p.k === 'hit' ? a : 1), 0, TAU); ctx.fill(); };
		parts.filter(low).forEach(draw); ctx.globalAlpha = 1;
		(S.a.swing || S.a.run && !S.b.run ? [S.b, S.a] : [S.a, S.b]).forEach(drawActor);
		c = ctx; shots.forEach(function (o) { glow(o.x, o.y, o.r * 4.5, 'rgba(255,150,50,.95)'); dot(o.x, o.y, o.r, '#ffb050'); dot(o.x - 2, o.y - 2, o.r * .55, '#fff0c0'); });
		ctx.globalCompositeOperation = 'lighter'; parts.filter(function (p) { return !low(p) && p.k !== 'leaf' && p.k !== 'snow'; }).forEach(draw); ctx.globalCompositeOperation = 'source-over'; parts.filter(function (p) { return p.k === 'leaf' || p.k === 'snow'; }).forEach(draw); ctx.globalAlpha = 1;
		rings = rings.filter(function (r) { r.t += step / 260; if (r.t >= 1) return false; ctx.strokeStyle = r.col; ctx.globalAlpha = 1 - r.t; ctx.lineWidth = 7 * (1 - r.t); ctx.beginPath(); ctx.arc(r.x, r.y, r.r * ease.out(r.t), 0, TAU); ctx.stroke(); ctx.globalAlpha = 1; return true; });
		floats = floats.filter(function (f) {
			f.t += dt / 950; if (f.t >= 1) return false;
			var z = f.t < .16 ? mix(.5, 1.25, f.t / .16) : mix(1.25, 1, Math.min(1, (f.t - .16) / .16)), size = (f.cls === 'forte' ? 54 : f.cls === 'nada' ? 30 : f.cls === 'bloqueio' ? 34 : 42) * z;
			ctx.save(); ctx.globalAlpha = Math.min(1, (1 - f.t) * 3); ctx.font = '800 ' + size + 'px Alegreya, Georgia, serif'; ctx.textAlign = 'center'; ctx.lineJoin = 'round'; ctx.lineWidth = 8; ctx.strokeStyle = { cura: '#14502a', nada: '#1b2226', bloqueio: '#1d4666' }[f.cls] || '#7a1409'; ctx.fillStyle = f.cls === 'forte' ? '#ffe08a' : '#fff'; var y = Math.max(46, f.y) - ease.out(f.t) * 34; ctx.strokeText(f.text, f.x, y); ctx.fillText(f.text, f.x, y); ctx.restore(); return true;
		});
		S.a.flash *= Math.pow(.84, dt / 16); S.b.flash *= Math.pow(.84, dt / 16);
	}
	requestAnimationFrame(frame);
}

/* ---------- Ligação com a página ---------- */
var box = null, stage = null, shown = '', busy = false;
function setup() {
	var arena = document.querySelector('.arena[data-heroi]');
	if (!arena || !window.Path2D || !window.Promise || !window.fetch || matchMedia('(prefers-reduced-motion:reduce)').matches) return;
	if (!box) {
		box = document.createElement('div'); box.className = 'palco';
		box.innerHTML = '<canvas aria-hidden="true"></canvas><div class="palco-botoes"><button type="button" class="palco-pular" hidden>Pular</button><button type="button" class="som"></button></div>';
		stage = new Stage(box.firstChild);
		var b = box.querySelector('.som'), label = function () { b.textContent = sound ? 'Som ligado' : 'Som desligado'; b.setAttribute('aria-pressed', String(sound)); };
		b.addEventListener('click', function () { sound = !sound; try { localStorage.setItem('luta-som', sound ? '1' : '0'); } catch (e) {} label(); beep('hit'); }); label();
	}
	var d = arena.dataset, key = d.heroi + d.monstro + (d.rival || ''), foe = d.rival ? heroBody(JSON.parse(d.rival), true) : BODIES[d.monstro] || BODIES.morto_vivo, first = key !== shown;
	arena.parentNode.insertBefore(box, arena); arena.classList.add('com-palco');
	if (first) { stage.cast(heroBody(JSON.parse(d.heroi)), foe, d.rival ? 'arena' : foe.place); shown = key; }
	var ev = JSON.parse(d.eventos || '[]'), hp = JSON.parse(d.vida || 'null'), cards = arena.querySelectorAll('.lutador'), end = document.querySelector('.fim'), fell = d.caiu || '', skip = box.querySelector('.palco-pular'), bars = {};
	arena.querySelectorAll('.golpe-recebido').forEach(function (x) { x.remove(); });
	skip.hidden = true;
	if (end) arena.parentNode.insertBefore(end, arena.nextSibling);
	if (!ev.length) { if (first && !fell) stage.enter(); else stage.settle(fell); return; }
	if (cards.length === 2 && hp) ['a', 'b'].forEach(function (k, i) { var el = cards[i].querySelector('.barra'), m = el.querySelector('span').textContent.split('/'); bars[k] = { i: el.querySelector('i'), s: el.querySelector('span'), now: hp[i], max: parseInt(m[1], 10), w: el.querySelector('i').style.width, t: el.querySelector('span').textContent }; });
	var show = function (k) { var b = bars[k]; if (!b) return; b.i.style.width = b.now / b.max * 100 + '%'; b.s.textContent = b.now + ' / ' + b.max; };
	show('a'); show('b');
	stage.onhit = function (k, v) { var b = bars[k]; if (!b) return; b.now = Math.max(0, Math.min(b.max, b.now + v)); show(k); };
	if (end) end.classList.add('espera');
	var done = function () { // no fim vale sempre o que o servidor mandou
		Object.keys(bars).forEach(function (k) { bars[k].i.style.width = bars[k].w; bars[k].s.textContent = bars[k].t; });
		if (end) end.classList.remove('espera'); skip.hidden = true; stage.onhit = null;
	};
	skip.onclick = function () { stage.settle(fell); done(); };
	skip.hidden = ev.length < 5;
	stage.play(ev, fell, ev.length > 8).then(function (ok) { if (ok) done(); }, function (e) { done(); throw e; });
}

/** Envia o golpe e troca só o miolo da página. Se algo falhar, envia do jeito comum. */
document.addEventListener('submit', function (e) {
	var f = e.target, by = e.submitter;
	if (!box || !box.isConnected || e.defaultPrevented || !/battlem\.php$/.test(f.getAttribute('action') || '') || f.method !== 'post') return;
	e.preventDefault(); e.stopImmediatePropagation();
	if (busy) return;
	busy = true;
	var data = new FormData(f); if (by && by.name) data.set(by.name, by.value);
	var host = document.querySelector('.arena').parentNode; host.classList.add('enviando');
	fetch(f.action, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) {
		if (!r.ok) throw r.status;
		if (!/battlem\.php$/.test(r.url)) { location.href = r.url; return null; }
		return r.text();
	}).then(function (html) {
		busy = false; if (html === null) return;
		var doc = new DOMParser().parseFromString(html, 'text/html'), arena = doc.querySelector('.arena');
		if (!arena) { location.href = 'battlem.php'; return; }
		stage.settle(''); box.remove();
		host.classList.remove('enviando'); host.replaceChildren.apply(host, Array.from(arena.parentNode.childNodes));
		['header .barra', 'header .ouro', '.cartao-avatar'].forEach(function (q) { var a = document.querySelectorAll(q), b = doc.querySelectorAll(q); if (a.length === b.length) a.forEach(function (x, i) { x.replaceWith(b[i]); }); });
		setup();
		var t = document.activeElement; if (by && (!t || t === document.body)) { var n = document.querySelector('.golpes button[value="' + by.value + '"]:not([disabled])'); if (n) n.focus({ preventScroll: true }); }
	}).catch(function () { busy = false; location.href = 'battlem.php'; });
}, true);
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup); else setup();
})();
