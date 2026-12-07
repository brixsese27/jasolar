(function () {
  try {
    var saved = window.localStorage.getItem('jasolar_admin_theme');
    if (saved === 'dark' || saved === 'light') {
      document.documentElement.setAttribute('data-admin-theme', saved);
    }
  } catch (e) {
  }
})();
