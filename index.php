<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <?php
    // Ensure session is started and CSRF token exists
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  ?>
  <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES); ?>" />

  <!-- Task 21: Web App Manifest -->
  <link rel="manifest" href="manifest.json" />

  <!-- Task 22: Theme color -->
  <meta name="theme-color" content="#1E3A8A" />

  <!-- Task 23: iOS PWA meta tags -->
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
  <meta name="apple-mobile-web-app-title" content="BarMS Pro" />
  <link rel="apple-touch-icon" href="assets/icons/icon-192.png" />
  <link rel="icon" type="image/png" sizes="192x192" href="assets/icons/icon-192.png" />

  <title>BarMS Pro — Bar Management System</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/main.css" />
  <link rel="stylesheet" href="assets/css/components.css" />
  <link rel="stylesheet" href="assets/css/responsive.css" />
</head>

<body>

  <!-- LOGIN -->
  <div class="login-wrap" id="loginWrap" style="display:none">
    <div class="login-card">
      <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
        <button class="btn btn-ghost btn-sm" onclick="toggleLangLogin()" id="loginLangBtn"
          style="font-weight:700;font-size:12px">🇫🇷 Français</button>
      </div>
      <div class="login-logo">
        <h1>🍺 BarMS pro</h1>
        <p id="loginSubtitle">Bar Management System — Rwanda 🇷🇼</p>
      </div>
      <div class="form-group">
        <label class="form-label" id="loginUserLabel">Username</label>
        <input class="form-input" id="loginUser" placeholder="Enter your username" value="" />
      </div>
      <div class="form-group">
        <label class="form-label" id="loginPassLabel">Password</label>
        <input class="form-input" type="password" id="loginPass" placeholder="Enter your password" value=""
          onkeydown="if(event.key==='Enter')doLogin()" />
      </div>
      <div id="loginErr" style="color:var(--red);font-size:12px;margin-bottom:10px;display:none">❌ <span
          id="loginErrMsg">Invalid credentials. Try again.</span></div>
      <button class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;font-size:15px"
        onclick="doLogin()" id="loginBtn">Sign In →</button>
    </div>
  </div>

  <!-- APP SHELL -->
  <div class="app" id="appShell" style="display:none">
    <!-- Mobile sidebar overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- SIDEBAR -->
    <div class="sidebar">
      <div class="sb-logo">
        <h1>🍺 BarMS </h1>
        <p>RWANDA BAR MANAGEMENT</p>
      </div>
      <div class="sb-user" onclick="showUserAccessInfo()">
        <div class="sb-avatar" id="avatarTxt">OW</div>
        <div class="sb-user-info">
          <p id="sidebarName">Owner</p>
          <span id="sidebarRole">Owner</span>
        </div>
      </div>
      <div class="sidebar-nav">
        <div class="sb-section">
          <div class="sb-label">Main</div>
          <div class="nav-item active" id="nav-dashboard" onclick="showPage('dashboard')"><span
              class="nav-icon">📊</span> Dashboard</div>
          <div class="nav-item" id="nav-sales" onclick="showPage('sales')"><span class="nav-icon">🛒</span> Sales /
            Kugurisha</div>
<div class="nav-item" id="nav-tables" onclick="showPage('tables')"><span class="nav-icon">🪑</span> Gucunga Ameza</div>
          <div class="nav-item" id="nav-quicksale" onclick="showPage('quicksale')"><span class="nav-icon">⚡</span> Quick
            Sale</div>
        </div>
        <div class="sb-section">
          <div class="sb-label">Management</div>
          <div class="nav-item" id="nav-stock" onclick="showPage('stock')"><span class="nav-icon">📦</span> Stock
            Control</div>
          <div class="nav-item" id="nav-products" onclick="showPage('products')"><span class="nav-icon">📋</span>
            Products</div>
          <div class="nav-item" id="nav-expenses" onclick="showPage('expenses')"><span class="nav-icon">💸</span>
            Expenses</div>
          <div class="nav-item" id="nav-kitchen" onclick="showPage('kitchen')"><span class="nav-icon">🍳</span> Kitchen
          </div>
        </div>
        <div class="sb-section">
          <div class="sb-label">Reports & People</div>
          <div class="nav-item" id="nav-reports" onclick="showPage('reports')"><span class="nav-icon">📈</span> Reports
          </div>
          <div class="nav-item" id="nav-charts" onclick="showPage('charts')"><span class="nav-icon">📉</span> Charts
          </div>
          <div class="nav-item" id="nav-employees" onclick="showPage('employees')"><span class="nav-icon">👥</span>
            Employees</div>
          <div class="nav-item" id="nav-custdebts" onclick="showPage('custdebts')"><span class="nav-icon">💳</span>
            Customer Debts</div>
          <div class="nav-item" id="nav-voidreqs" onclick="showPage('voidreqs')" style="position:relative"><span
              class="nav-icon">🚫</span> Void Requests<span class="nav-badge" id="voidReqBadge"
              style="display:none">0</span></div>
          <div class="nav-item" id="nav-audit" onclick="showPage('audit')"><span class="nav-icon">📋</span> Audit Log
          </div>
          <div class="nav-item" id="nav-settings" onclick="showPage('settings')"><span class="nav-icon">⚙️</span>
            Settings</div>
        </div>
      </div>
      <div class="sb-bottom">
        <div class="nav-item-logout" onclick="doLogout()"><span class="nav-icon">🔓</span> Gusohoka / Logout</div>
      </div>
    </div>

    <!-- MAIN -->
    <div class="main">
      <!-- TOPBAR -->
      <div class="topbar">
        <div class="topbar-left" style="display:flex;align-items:center;gap:12px">
          <div class="hamburger" onclick="event.stopPropagation();toggleSidebar()" id="hamburgerBtn">
            <span></span><span></span><span></span>
          </div>
          <div>
            <h2 id="pageTitle">Dashboard</h2>
            <p id="pageDate"></p>
          </div>
        </div>
        <div class="topbar-right" style="position:relative">
          <button class="btn btn-ghost btn-sm" onclick="showSummary()" data-i18n="endOfDay" id="topbarEndOfDay">📋 End of Day</button>
          <button class="btn btn-ghost btn-sm" onclick="showSearch()" data-i18n="search">🔍 Search</button>
          <!-- Task 73: Sync status badge -->
          <span id="syncBadge" style="display:none;font-size:11px;font-weight:600;padding:3px 8px;border-radius:12px;color:#fff;cursor:pointer" onclick="updateSyncBadge()"></span>
          <button class="btn-icon" onclick="toggleNotif()" style="position:relative">
            🔔
            <span class="notif-dot" id="notifDot"></span>
          </button>
          <button class="btn btn-ghost btn-sm" onclick="toggleLanguage()" id="langBtn"
            style="font-weight:700;letter-spacing:.05em;min-width:52px">🇫🇷 FR</button>
          <button class="btn btn-primary btn-sm" onclick="showPage('quicksale')" data-i18n="quickSale">+ Quick Sale</button>

          <!-- NOTIF PANEL -->
          <div class="notif-panel" id="notifPanel">
            <div
              style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
              <span style="font-size:13px;font-weight:700">Notifications</span>
              <span id="markAllReadBtn" style="font-size:11px;color:var(--gold);cursor:pointer"
                onclick="markAllRead()">Mark all read</span>
            </div>
            <div id="notifList"></div>
          </div>
        </div>
      </div>

      <!-- CONTENT — one PHP include per page -->
      <div class="content" id="mainContent">

        <?php include 'pages/dashboard.html'; ?>
        <?php include 'pages/sales.html'; ?>
        <?php include 'pages/quicksale.html'; ?> 
        <?php include 'pages/tables.html'; ?>
        <?php include 'pages/stock.html'; ?>
        <?php include 'pages/products.html'; ?>
        <?php include 'pages/expenses.html'; ?>
        <?php include 'pages/kitchen.html'; ?>
        <?php include 'pages/reports.html'; ?>
        <?php include 'pages/charts.html'; ?>
        <?php include 'pages/employees.html'; ?>
        <?php include 'pages/settings.html'; ?>
        <?php include 'pages/custdebts.html'; ?>
        <?php include 'pages/voidreqs.html'; ?>
        <?php include 'pages/audit.html'; ?>

      </div><!-- /content -->
    </div><!-- /main -->
  </div><!-- /app -->

  <!-- MODAL -->
  <div class="overlay" id="modalOverlay">
    <div class="modal" id="modalBox">
      <div id="modalContent"></div>
      <button class="btn btn-ghost" style="margin-top:16px;width:100%;justify-content:center" onclick="closeModal()">✕
        Close</button>
    </div>
  </div>

  <!-- Task 72: Offline banner -->
  <div id="offlineBanner" style="display:none;position:fixed;top:0;left:0;right:0;background:#F05C7A;color:#fff;padding:8px 16px;align-items:center;gap:10px;z-index:10000;font-size:13px;font-weight:600">
    <span>🔴 You are offline — showing last saved data</span>
    <span style="margin-left:auto;font-size:11px;opacity:0.8">Data will refresh when connection returns</span>
  </div>

  <!-- JS — load order matters: db-local first, then utils, api, auth, navigation, then page modules -->
  <script src="assets/js/db-local.js"></script>
  <script src="assets/js/license.js?v=2.1"></script>
  <script src="assets/js/data-limit.js?v=2.1"></script>
  <script src="assets/js/utils.js"></script>
  <script src="assets/js/api.js"></script>
  <script src="assets/js/perf.js"></script>
  <script src="assets/js/auth.js"></script>
  <script src="assets/js/navigation.js"></script>
  <script src="assets/js/dashboard.js"></script>
  <script src="assets/js/sales.js"></script>
  <script src="assets/js/stock.js"></script>
  <script src="assets/js/products.js"></script>
  <script src="assets/js/expenses.js"></script>
  <script src="assets/js/kitchen.js"></script>
  <script src="assets/js/reports.js"></script>
  <script src="assets/js/charts.js"></script>
  <script src="assets/js/employees.js"></script>
  <script src="assets/js/misc.js"></script>
  <script src="assets/js/settings.js"></script>
  <script src="assets/js/offline-ui.js"></script>
  <script src="assets/js/sync.js?v=2.1"></script>

  <!-- PWA: Install banner (Android/Desktop) -->
  <div id="pwaInstallBanner" style="display:none;position:fixed;bottom:0;left:0;right:0;background:#1E3A8A;color:#fff;padding:12px 16px;align-items:center;gap:12px;z-index:9999;box-shadow:0 -4px 16px rgba(0,0,0,0.2)">
    <span style="font-size:22px">🍺</span>
    <div style="flex:1">
      <div style="font-size:13px;font-weight:700">Install BarMS Pro</div>
      <div style="font-size:11px;opacity:0.8">Add to home screen for quick access</div>
    </div>
    <button onclick="installApp()" style="background:#fff;color:#1E3A8A;border:none;padding:8px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer">Install</button>
    <button onclick="dismissInstallBanner()" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;padding:4px">×</button>
  </div>

  <!-- PWA: iOS install tip -->
  <div id="pwaIosTip" style="display:none;position:fixed;bottom:0;left:0;right:0;background:#1E3A8A;color:#fff;padding:12px 16px;align-items:center;gap:12px;z-index:9999;box-shadow:0 -4px 16px rgba(0,0,0,0.2)">
    <span style="font-size:22px">🍺</span>
    <div style="flex:1">
      <div style="font-size:13px;font-weight:700">Install BarMS Pro</div>
      <div style="font-size:11px;opacity:0.8">Tap <strong>Share ↑</strong> then <strong>Add to Home Screen</strong></div>
    </div>
    <button onclick="dismissIosTip()" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;padding:4px">×</button>
  </div>

  <!-- PWA: Update available banner -->
  <div id="pwaUpdateBanner" style="display:none;position:fixed;top:0;left:0;right:0;background:#0EA875;color:#fff;padding:10px 16px;align-items:center;gap:12px;z-index:9999">
    <span style="flex:1;font-size:13px;font-weight:600">🔄 Update available — tap to refresh</span>
    <button onclick="applyUpdate()" style="background:#fff;color:#0EA875;border:none;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer">Refresh</button>
  </div>

  <!-- Task 24 & 52: Service worker registration + pwa.js -->
  <script src="assets/js/pwa.js"></script>

  <script>
    // ── INIT ──────────────────────────────────────────────────
    document.addEventListener('click', closeNotifOutside);
    document.getElementById('modalOverlay').addEventListener('click', function(e) {
      if (e.target === document.getElementById('modalOverlay')) closeModal();
    });
    document.querySelectorAll('.nav-item,.nav-item-logout').forEach(function(el) {
      el.addEventListener('click', function() { if (window.innerWidth <= 768) closeSidebar(); });
    });

    // Language (from localStorage)
    // Initialize license system FIRST before anything else
  openDB().then(() => initLicenseSystem());
  currentLang = localStorage.getItem('barms_lang') || 'en';
    applyLanguage();
    document.getElementById('pageDate').textContent = new Date().toLocaleDateString(
      currentLang === 'fr' ? 'fr-FR' : 'en-RW',
      { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }
    );

    // Periodic checks
    setInterval(checkLowStock, 5 * 60 * 1000);
    setInterval(runPeriodicFraudCheck, 300000);
  </script>

<script>
// Close sidebar when clicking outside
document.addEventListener('click', function(e) {
  const sidebar = document.querySelector('.sidebar');
  const hamburger = document.getElementById('hamburgerBtn');
  if (!sidebar || !hamburger) return;
  if (sidebar.classList.contains('open') &&
      !sidebar.contains(e.target) &&
      !hamburger.contains(e.target)) {
    closeSidebar();
  }
});
</script>
<script src="assets/js/tables.js"></script></body>
</html>
