  </main>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container footer-content">
      <div class="footer-brand">
        <img src="assets/logo.png" alt="Hostel Logo" class="footer-logo" width="50" height="50">
        <div>
          <h4>Hostel Management System</h4>
          <p>Central Student Residency Portal</p>
        </div>
      </div>
      <div class="footer-links">
        <span>Helpline: +91 98220 12345</span>
        <span>•</span>
        <span>Email: warden@ajmvps.edu</span>
        <span>•</span>
        <span>Office: 0241-2345678</span>
      </div>
    </div>
  </footer>

  <script>
    function showToast(message, type = 'info') {
      const container = document.getElementById('toastContainer');
      if (!container) return;
      const toast = document.createElement('div');
      toast.className = `toast toast-${type}`;
      const icon = type === 'success' ? '✅' : (type === 'error' ? '⚠️' : 'ℹ️');
      toast.innerHTML = `<span style="font-size:1.1rem;">${icon}</span><span class="toast-message">${message}</span>`;
      container.appendChild(toast);
      setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
      }, 4000);
    }
  </script>
</body>
</html>
