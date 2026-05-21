  </div><!-- end page-body -->
</div><!-- end main-content -->

<script>
// Mobile sidebar toggle
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// Auto-dismiss alerts
document.querySelectorAll('.alert').forEach(function(alert) {
  setTimeout(function() {
    alert.style.transition = 'opacity 0.5s';
    alert.style.opacity = '0';
    setTimeout(function() { alert.style.display = 'none'; }, 500);
  }, 4000);
});

// Format currency inputs on blur
document.querySelectorAll('.currency-input').forEach(function(input) {
  input.addEventListener('blur', function() {
    if (this.value) {
      this.value = parseFloat(this.value).toFixed(2);
    }
  });
});
</script>
</body>
</html>
