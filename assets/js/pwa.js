/* ═══════════════════════════════════════════════════
   BARMS PRO — pwa.js
   Tasks 49-52: Install prompt, iOS tip, update notification
   Depends on: utils.js
═══════════════════════════════════════════════════ */

// ── Install prompt (Task 49) ──────────────────────
let _installPrompt = null;

// Capture the install prompt before it fires
window.addEventListener('beforeinstallprompt', e => {
  e.preventDefault();
  _installPrompt = e;
  showInstallBanner();
});

function showInstallBanner() {
  // Don't show if already dismissed
  if (localStorage.getItem('barms_install_dismissed')) return;

  const banner = document.getElementById('pwaInstallBanner');
  if (banner) {
    banner.style.display = 'flex';
  }
}

function installApp() {
  if (!_installPrompt) return;
  _installPrompt.prompt();
  _installPrompt.userChoice.then(result => {
    if (result.outcome === 'accepted') {
      console.log('[PWA] User installed the app');
      localStorage.setItem('barms_installed', '1');
    }
    dismissInstallBanner();
  });
}

function dismissInstallBanner() {
  const banner = document.getElementById('pwaInstallBanner');
  if (banner) banner.style.display = 'none';
  localStorage.setItem('barms_install_dismissed', '1');
}

// ── iOS install tip (Task 50) ─────────────────────
function isIos() {
  return /iphone|ipad|ipod/i.test(navigator.userAgent);
}
function isInStandaloneMode() {
  return window.matchMedia('(display-mode: standalone)').matches ||
         window.navigator.standalone === true;
}

function showIosTip() {
  if (!isIos()) return;
  if (isInStandaloneMode()) return;
  if (localStorage.getItem('barms_ios_tip_dismissed')) return;

  const tip = document.getElementById('pwaIosTip');
  if (tip) {
    tip.style.display = 'flex';
  }
}

function dismissIosTip() {
  const tip = document.getElementById('pwaIosTip');
  if (tip) tip.style.display = 'none';
  localStorage.setItem('barms_ios_tip_dismissed', '1');
}

// ── Service Worker registration & update (Tasks 51-52) ────────
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    // Register service worker
    navigator.serviceWorker.register('./sw.js')
      .then(registration => {
        console.log('[PWA] Service Worker registered. Scope:', registration.scope);

        // Check for updates
        registration.addEventListener('updatefound', () => {
          const newWorker = registration.installing;
          newWorker.addEventListener('statechange', () => {
            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
              showUpdateNotification(registration);
            }
          });
        });

        // Save last sync time
        localStorage.setItem('barms_last_sync', new Date().toISOString());
      })
      .catch(err => {
        console.error('[PWA] Service Worker registration failed:', err);
      });

    // When SW takes control — reload to get fresh content
    let refreshing = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (!refreshing) {
        refreshing = true;
        window.location.reload();
      }
    });

    // Show iOS tip after 3 seconds
    setTimeout(showIosTip, 3000);
  });
}

// ── Update notification (Task 51) ─────────────────
function showUpdateNotification(registration) {
  const updateBanner = document.getElementById('pwaUpdateBanner');
  if (updateBanner) {
    updateBanner.style.display = 'flex';
    // Store registration for use in applyUpdate()
    window._swRegistration = registration;
  }
}

function applyUpdate() {
  const banner = document.getElementById('pwaUpdateBanner');
  if (banner) banner.style.display = 'none';

  if (window._swRegistration && window._swRegistration.waiting) {
    window._swRegistration.waiting.postMessage({ type: 'SKIP_WAITING' });
  }
}

// Hide install banner when app is installed
window.addEventListener('appinstalled', () => {
  dismissInstallBanner();
  console.log('[PWA] App was installed');
});
