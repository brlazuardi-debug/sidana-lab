// SiDana-Kampus — JavaScript kecil, tanpa inline script (sesuai CSP).
document.addEventListener('DOMContentLoaded', () => {
  // Konfirmasi sebelum aksi penting: <form data-konfirmasi="Yakin?">
  document.querySelectorAll('form[data-konfirmasi]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.konfirmasi)) e.preventDefault();
    });
  });

  // Cegah klik ganda pada tombol submit (kenyamanan UI). Catatan: ini BUKAN
  // perlindungan keamanan; race condition tetap ditangani di server.
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      form.querySelectorAll('button[type=submit]').forEach((b) => {
        setTimeout(() => { b.disabled = true; }, 0);
      });
    });
  });

  // Tombol salin token API.
  document.querySelectorAll('[data-salin]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.salin);
      if (!target) return;
      navigator.clipboard.writeText(target.textContent.trim()).then(() => {
        btn.textContent = 'Tersalin ✓';
      });
    });
  });
});
