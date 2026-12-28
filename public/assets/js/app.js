// app.js — TemuKembali
document.addEventListener('DOMContentLoaded', function () {
  // 1. Salin Kode Laporan ke Clipboard (Section 6.5)
  const copyButtons = document.querySelectorAll('[data-copy-code]');
  copyButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      const code = this.getAttribute('data-copy-code');
      if (!code) return;

      const originalText = this.innerText;
      navigator.clipboard.writeText(code).then(() => {
        this.innerText = 'Kode tersalin';
        this.classList.add('btn-tk-sekunder');
        setTimeout(() => {
          this.innerText = originalText;
          this.classList.remove('btn-tk-sekunder');
        }, 2000);
      }).catch(() => {
        // Fallback jika navigator.clipboard gagal
        const tempInput = document.createElement('input');
        tempInput.value = code;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        this.innerText = 'Kode tersalin';
        setTimeout(() => {
          this.innerText = originalText;
        }, 2000);
      });
    });
  });

  // 2. Mencegah Double Submit pada Form (Section 5.2)
  const forms = document.querySelectorAll('form[data-prevent-double-submit]');
  forms.forEach(function (form) {
    form.addEventListener('submit', function (e) {
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.dataset.originalText = submitBtn.innerText;
        submitBtn.innerText = 'Mengirim…';
      }
    });
  });

  // 3. Interaktivitas Pemilih Jenis Laporan (Form Lapor Section 5.5)
  const formBox = document.querySelector('.form-box');
  const typeRadios = document.querySelectorAll('input[name="type"]');
  if (formBox && typeRadios.length > 0) {
    function updateFormBorder() {
      const selected = document.querySelector('input[name="type"]:checked');
      if (selected) {
        if (selected.value === 'lost') {
          formBox.classList.add('form-box--lost');
          formBox.classList.remove('form-box--found');
        } else if (selected.value === 'found') {
          formBox.classList.add('form-box--found');
          formBox.classList.remove('form-box--lost');
        }
      }
    }
    typeRadios.forEach(r => r.addEventListener('change', updateFormBorder));
    updateFormBorder();
  }

  // 4. Pengendali Dialog Konfirmasi Bawaan (Section 5.7) dengan event delegation
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-dialog-target]');
    if (trigger) {
      e.preventDefault();
      const targetId = trigger.getAttribute('data-dialog-target');
      const dialog = document.getElementById(targetId);
      if (dialog && typeof dialog.showModal === 'function') {
        dialog.showModal();
      }
      return;
    }

    const closeBtn = e.target.closest('[data-dialog-close]');
    if (closeBtn) {
      const dialog = closeBtn.closest('dialog');
      if (dialog && typeof dialog.close === 'function') {
        dialog.close();
      }
    }
  });

  // 4b. Pengendali field kondisional pada form ubah status admin (event delegation agar tetap aktif setelah navigasi parsial)
  document.addEventListener('change', function (e) {
    if (!e.target || e.target.id !== 'status' || !e.target.closest('#status-form')) return;
    const val = e.target.value;
    const foundBox = document.getElementById('found-details-fields');
    const resolutionBox = document.getElementById('resolution-fields');
    const foundLocation = document.getElementById('found_location');
    const foundAt = document.getElementById('found_at');
    const foundNotes = document.getElementById('found_notes');
    const resolutionNote = document.getElementById('resolution_note');
    const isFound = val === 'ditemukan';
    const isDone = val === 'selesai';

    if (foundBox) foundBox.classList.toggle('d-none', !isFound);
    if (resolutionBox) resolutionBox.classList.toggle('d-none', !isDone);
    if (foundLocation) foundLocation.required = isFound;
    if (foundAt) foundAt.required = isFound;
    if (foundNotes) foundNotes.required = isFound;
    if (resolutionNote) resolutionNote.required = isDone;
  });

  // 4c. Toggle ikon mata lihat/sembunyikan password berbasis event delegation
  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('[data-toggle-password]');
    if (!toggleBtn) return;
    const input = document.getElementById(toggleBtn.getAttribute('data-toggle-password'));
    if (!input) return;

    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    const showIcon = toggleBtn.querySelector('[data-eye-show]');
    const hideIcon = toggleBtn.querySelector('[data-eye-hide]');
    if (showIcon) showIcon.classList.toggle('d-none', isHidden);
    if (hideIcon) hideIcon.classList.toggle('d-none', !isHidden);
    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
    const label = isHidden ? 'Sembunyikan password' : 'Lihat password';
    toggleBtn.setAttribute('aria-label', label);
    toggleBtn.setAttribute('title', label);
  });

  // 5. Scroll otomatis ke chip kategori aktif (terutama di layar mobile)
  function scrollToActiveChip() {
    const chipContainers = document.querySelectorAll('.chip-scroll');
    chipContainers.forEach(function (container) {
      const activeChip = container.querySelector('.chip-kategori.active');
      if (activeChip) {
        const containerRect = container.getBoundingClientRect();
        const chipRect = activeChip.getBoundingClientRect();
        const offset = (chipRect.left - containerRect.left) + container.scrollLeft;
        container.scrollLeft = offset - (containerRect.width / 2) + (chipRect.width / 2);
      }
    });
  }

  scrollToActiveChip();
  requestAnimationFrame(scrollToActiveChip);

  // 6. Toggle Sidebar Admin (Hamburger Menu untuk Desktop & Mobile) + Navigasi Konten Parsial
  const sidebarToggle = document.getElementById('admin-sidebar-toggle');
  const adminShell = document.getElementById('admin-shell');
  const sidebar = document.getElementById('admin-sidebar');
  const sidebarBackdrop = document.getElementById('admin-sidebar-backdrop');
  const adminContent = document.getElementById('admin-page-content');

  if (sidebarToggle && adminShell && sidebar && sidebarBackdrop) {
    const isDesktop = () => window.matchMedia('(min-width: 992px)').matches;

    // Pulihkan status collapse desktop dari localStorage
    if (isDesktop() && localStorage.getItem('tk_admin_sidebar_collapsed') === '1') {
      adminShell.classList.add('is-collapsed');
      sidebarToggle.setAttribute('aria-expanded', 'false');
    }

    function closeMobileDrawer() {
      sidebar.classList.remove('open');
      sidebarBackdrop.classList.remove('show');
      if (!isDesktop()) {
        sidebarToggle.setAttribute('aria-expanded', 'false');
      }
    }

    sidebarToggle.addEventListener('click', function () {
      if (isDesktop()) {
        const collapsed = adminShell.classList.toggle('is-collapsed');
        localStorage.setItem('tk_admin_sidebar_collapsed', collapsed ? '1' : '0');
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      } else {
        const willOpen = !sidebar.classList.contains('open');
        sidebar.classList.toggle('open', willOpen);
        sidebarBackdrop.classList.toggle('show', willOpen);
        sidebarToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      }
    });

    sidebarBackdrop.addEventListener('click', closeMobileDrawer);

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        closeMobileDrawer();
      }
    });

    // Navigasi parsial pada link sidebar agar hanya #admin-page-content yang dimuat ulang
    if (adminContent) {
      const navLinks = sidebar.querySelectorAll('.admin-sidebar__nav a.admin-sidebar__link');

      function syncActiveLink(targetUrl) {
        const targetPath = new URL(targetUrl, window.location.origin).pathname;
        navLinks.forEach(function (link) {
          const linkPath = new URL(link.href, window.location.origin).pathname;
          const isMatch = linkPath === targetPath || (linkPath === '/admin/laporan' && targetPath.startsWith('/admin/laporan/'));
          link.classList.toggle('active', isMatch);
        });
      }

      async function loadAdminPage(url, pushHistory) {
        adminContent.classList.add('admin-page-loading');
        syncActiveLink(url);
        closeMobileDrawer();

        try {
          const res = await fetch(url, {
            headers: { 'Accept': 'text/html' },
            credentials: 'same-origin',
          });

          const finalPath = new URL(res.url, window.location.origin).pathname;
          if (!res.ok || finalPath === '/admin/login') {
            window.location.href = res.url || url;
            return;
          }

          const html = await res.text();
          const doc = new DOMParser().parseFromString(html, 'text/html');
          const nextContent = doc.getElementById('admin-page-content');
          if (!nextContent) {
            window.location.href = res.url || url;
            return;
          }

          adminContent.innerHTML = nextContent.innerHTML;
          if (doc.title) {
            document.title = doc.title;
          }
          if (pushHistory) {
            history.pushState({ adminUrl: res.url }, '', res.url);
          }
          syncActiveLink(res.url);
          window.scrollTo({ top: 0, behavior: 'instant' });
        } catch (err) {
          window.location.href = url;
        } finally {
          adminContent.classList.remove('admin-page-loading');
        }
      }

      navLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
          if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
          }
          e.preventDefault();
          if (window.location.href === this.href) {
            closeMobileDrawer();
            return;
          }
          loadAdminPage(this.href, true);
        });
      });

      window.addEventListener('popstate', function () {
        if (window.location.pathname.startsWith('/admin/')) {
          loadAdminPage(window.location.href, false);
        }
      });
    }
  }
});

