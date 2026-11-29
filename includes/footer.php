</main>
<footer class="footer">
  <span>&copy; <?= date('Y') ?> CareQueue · A Digital Clinic Appointment, Queue, and Patient Service Management System</span>
  <span>The Hatch 2026 · Aquiler · Dela Cruz · Dela Peña · Minay · Lozada</span>
</footer>
<script>
(function () {
  var k = 'cq_scroll_' + location.pathname + location.search;
  var y = sessionStorage.getItem(k);
  if (y !== null) {
    window.scrollTo(0, parseInt(y, 10) || 0);
    sessionStorage.removeItem(k);
  }
  if (document.querySelector('meta[http-equiv="refresh"]')) {
    window.addEventListener('pagehide', function () {
      sessionStorage.setItem(k, String(window.scrollY));
    });
  }
  document.addEventListener('animationstart', function (e) {
    e.target.style.willChange = 'transform, opacity';
  });
  document.addEventListener('animationend', function (e) {
    e.target.style.willChange = '';
  });
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
})();
</script>
</body>
</html>
