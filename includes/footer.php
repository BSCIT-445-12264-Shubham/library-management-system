<?php // includes/footer.php ?>
<footer class="lib-footer">
  <p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. Built with PHP + MySQL.</p>
</footer>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script>
// Auto-hide alerts after 4 seconds
setTimeout(function(){
  document.querySelectorAll('.alert').forEach(function(el){
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(function(){ el.remove(); }, 500);
  });
}, 4000);
</script>
<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>
