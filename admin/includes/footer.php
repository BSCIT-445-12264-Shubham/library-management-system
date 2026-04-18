<?php // admin/includes/footer.php ?>
  </div><!-- /.content-area -->
</div><!-- /.main-wrap -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}
// Auto-dismiss alerts
setTimeout(function(){
  document.querySelectorAll('.alert').forEach(function(el){
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(function(){ if(el.parentElement) el.parentElement.remove(); }, 500);
  });
}, 4500);
// Confirm delete
function confirmDelete(url, name) {
  if (confirm('Delete "' + name + '"? This cannot be undone.')) {
    window.location.href = url;
  }
}
</script>
<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>
