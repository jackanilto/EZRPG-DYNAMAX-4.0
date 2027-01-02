</main>
</div>
<footer class="rodape"><?= e($config_name) ?> <?= e($version ?? '') ?>, baseado no ezRPG. Licença <a rel="license" href="https://creativecommons.org/licenses/by-nc-sa/3.0/">CC BY-NC-SA 3.0</a></footer>
<script>
document.getElementById('abrir-menu').onclick = function () {
  var on = document.body.classList.toggle('menu-aberto');
  this.setAttribute('aria-expanded', on);
};
document.querySelectorAll('[data-copiar]').forEach(function (b) {
  b.onclick = function () {
    var box = document.getElementById(b.dataset.copiar), old = b.textContent;
    box.focus(); box.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) {}
    b.textContent = ok ? 'Copiado' : 'Use Ctrl+C';
    setTimeout(function () { b.textContent = old; }, 1800);
  };
});
document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
  f.onsubmit = function () { return confirm(f.dataset.confirmar); };
});
</script>
</body>
</html>
