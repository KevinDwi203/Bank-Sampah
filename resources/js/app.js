// ===================================
// BANK SAMPAH - Main App JS
// Autentikasi ditangani server (session Laravel), bukan localStorage.
// ===================================

function showToast(message, type = 'success', duration = 3000) {
  let toast = document.getElementById('globalToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'globalToast';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }
  toast.className = `toast ${type}`;
  toast.innerHTML = `<span>${type === 'success' ? '✅' : type === 'warning' ? '⚠️' : '❌'}</span> ${message}`;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), duration);
}

function openModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.add('show');
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('show');
}

function formatRupiah(num) {
  return 'Rp ' + Number(num).toLocaleString('id-ID');
}

function formatDate(dateStr) {
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
}

function confirmAction(message, onConfirm) {
  if (confirm(message)) onConfirm();
}

function initSidebar() {
  const sidebar = document.getElementById('sidebar');
  const mainContent = document.getElementById('mainContent');
  const toggleBtn = document.getElementById('sidebarToggle');
  const desktopToggleBtn = document.getElementById('sidebarDesktopToggle');
  const overlay = document.getElementById('sidebarOverlay');

  if (!sidebar) return;

  const isMobile = () => window.innerWidth <= 992;

  // Restore state from localStorage
  const savedCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
  if (!isMobile() && savedCollapsed) {
    sidebar.classList.add('collapsed');
    if (mainContent) mainContent.classList.add('expanded');
  } else if (!isMobile()) {
    sidebar.classList.remove('collapsed');
    if (mainContent) mainContent.classList.remove('expanded');
  }
  // Clear preload class after initial layout sync
  document.documentElement.classList.remove('sidebar-collapsed-preload');

  const toggleDesktop = () => {
    sidebar.classList.toggle('collapsed');
    if (mainContent) mainContent.classList.toggle('expanded');
    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
  };

  const toggleMobile = () => {
    sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('show');
  };

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (isMobile()) toggleMobile();
      else toggleDesktop();
    });
  }

  if (desktopToggleBtn) {
    desktopToggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      toggleDesktop();
    });
  }

  if (overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
    });
  }

  // Tutup sidebar otomatis saat menu diklik di perangkat mobile
  document.querySelectorAll('.sidebar-nav a').forEach(link => {
    link.addEventListener('click', () => {
      if (isMobile()) {
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('show');
      }
    });
  });
}

// ===================================
// VERTICAL SLIDE PAGINATION (AJAX Smooth Slide)
// ===================================
function initVerticalPagination() {
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.v-page-btn');
    if (!btn || btn.classList.contains('disabled') || btn.classList.contains('active')) return;

    const url = btn.getAttribute('href');
    if (!url || url === '#' || url.startsWith('javascript:')) return;

    e.preventDefault();
    const direction = btn.getAttribute('data-direction') || 'next';

    const closestCard = btn.closest('.card');
    const contentCard = (closestCard && closestCard.querySelector('table'))
      ? closestCard
      : (document.querySelector('.page-content') || closestCard);
    if (!contentCard) {
      window.location.href = url;
      return;
    }

    const slideClassOut = direction === 'next' ? 'ajax-slide-out-up' : 'ajax-slide-out-down';
    const slideClassIn = direction === 'next' ? 'ajax-slide-in-start-up' : 'ajax-slide-in-start-down';

    contentCard.classList.add('ajax-slide-container', slideClassOut);

    fetch(url, {
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(res => res.text())
      .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        const newDocTitle = doc.querySelector('title');
        if (newDocTitle) document.title = newDocTitle.textContent;

        let newContent = null;
        if (contentCard.classList.contains('page-content')) {
          newContent = doc.querySelector('.page-content');
        } else if (contentCard.id) {
          newContent = doc.getElementById(contentCard.id);
        }
        if (!newContent) {
          newContent = doc.querySelector('.card') || doc.querySelector('.page-content');
        }

        if (newContent) {
          contentCard.classList.remove(slideClassOut);
          contentCard.classList.add(slideClassIn);

          contentCard.innerHTML = newContent.innerHTML;
          window.history.pushState({ path: url }, '', url);

          requestAnimationFrame(() => {
            requestAnimationFrame(() => {
              contentCard.classList.remove(slideClassIn);
              setTimeout(() => {
                contentCard.classList.remove('ajax-slide-container');
              }, 300);
            });
          });

          // Re-initialize accordion
          initTransaksiAccordion();
        } else {
          window.location.href = url;
        }
      })
      .catch(err => {
        console.warn('Pagination fetch fallback:', err);
        window.location.href = url;
      });
  });

  window.addEventListener('popstate', () => {
    window.location.reload();
  });
}

// ===================================
// GROUPED TRANSAKSI ACCORDION
// ===================================
function initTransaksiAccordion() {
  document.querySelectorAll('.date-group-header').forEach(header => {
    if (header.dataset.accordionBound) return;
    header.dataset.accordionBound = 'true';

    header.addEventListener('click', () => {
      const group = header.closest('.transaksi-date-group');
      if (group) {
        group.classList.toggle('is-open');
      }
    });
  });

  const btnExpandAll = document.getElementById('btnExpandAll');
  if (btnExpandAll && !btnExpandAll.dataset.bound) {
    btnExpandAll.dataset.bound = 'true';
    btnExpandAll.addEventListener('click', () => {
      document.querySelectorAll('.transaksi-date-group').forEach(group => {
        group.classList.add('is-open');
      });
    });
  }

  const btnCollapseAll = document.getElementById('btnCollapseAll');
  if (btnCollapseAll && !btnCollapseAll.dataset.bound) {
    btnCollapseAll.dataset.bound = 'true';
    btnCollapseAll.addEventListener('click', () => {
      document.querySelectorAll('.transaksi-date-group').forEach(group => {
        group.classList.remove('is-open');
      });
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initSidebar();
  initVerticalPagination();
  initTransaksiAccordion();

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('show');
    });
  });

  window.addEventListener('resize', () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (window.innerWidth > 992) {
      if (sidebar) sidebar.classList.remove('open');
      if (overlay) overlay.classList.remove('show');
    }
  });
});

window.formatRupiah = formatRupiah;
window.formatDate = formatDate;
window.showToast = showToast;
window.confirmAction = confirmAction;
window.openModal = openModal;
window.closeModal = closeModal;
