    </main>
    <footer class="foot">&copy; <?= date('Y') ?> <?= h(CHURCH_NAME) ?> · Church Member Information and Management System (prototype)</footer>
  </div>
</div>
<script>
(function () {
  var b = document.getElementById('menuBtn'), s = document.getElementById('scrim'), body = document.body;
  function toggle(open) { body.classList.toggle('nav-open', open); }
  b.addEventListener('click', function () { toggle(!body.classList.contains('nav-open')); });
  s.addEventListener('click', function () { toggle(false); });
})();
</script>
</body>
</html>
