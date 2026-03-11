<?php
require_once __DIR__ . '/../confiq.php';
requireAdmin();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Edubook AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .admin-badge { background: var(--danger); color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px; }
        .stat-card.clickable { cursor: pointer; }
        .stat-card.clickable:hover { border-color: var(--accent); transform: translateY(-2px); }
        .action-btn { padding: 4px 10px; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; margin: 2px; transition: var(--transition); }
        .action-btn.approve { background: rgba(0,200,81,0.2); color: var(--success); }
        .action-btn.reject { background: rgba(255,68,68,0.2); color: var(--danger); }
        .action-btn.view { background: rgba(212,175,55,0.2); color: var(--accent); }
        .action-btn:hover { opacity: 0.8; }
        .settings-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .setting-item { display: flex; align-items: center; gap: 10px; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 8px; }
        .setting-item label { flex: 1; font-size: 14px; color: var(--text-light); }
        .setting-item input { width: 120px; }
        .wa-template { background: rgba(255,255,255,0.03); border-radius: 8px; padding: 15px; margin-bottom: 15px; }
        .wa-template h4 { margin-bottom: 8px; font-size: 14px; }
        .wa-template p { font-size: 13px; color: var(--text-muted); }
        @media(max-width:768px) { .settings-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="../index.html" class="logo">
                <i class="fas fa-book-open"></i>
                <span>Edubook <span class="gold">AI</span></span>
            </a>
        </div>
        <div class="sidebar-user">
            <div class="user-avatar"><span class="initial">A</span></div>
            <div class="user-info">
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                <span><span class="admin-badge">Admin</span></span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Admin</span>
                <a href="#" class="nav-item active" data-section="admin-dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="#" class="nav-item" data-section="admin-users"><i class="fas fa-users"></i> Kelola User</a>
                <a href="#" class="nav-item" data-section="admin-transactions"><i class="fas fa-receipt"></i> Transaksi</a>
                <a href="#" class="nav-item" data-section="admin-promos"><i class="fas fa-tags"></i> Promo</a>
                <a href="#" class="nav-item" data-section="admin-ai-stats"><i class="fas fa-chart-bar"></i> Statistik AI</a>
                <a href="#" class="nav-item" data-section="admin-chatlogs"><i class="fas fa-comments"></i> Chat Logs</a>
                <a href="#" class="nav-item" data-section="admin-whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                <a href="#" class="nav-item" data-section="admin-settings"><i class="fas fa-cog"></i> Settings</a>
            </div>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="nav-item logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <header class="topbar">
            <button class="hamburger-dash" id="toggleSidebar"><i class="fas fa-bars"></i></button>
            <div class="topbar-right"><div class="user-menu"><span class="admin-badge">Admin</span> <?= htmlspecialchars($user['nama']) ?></div></div>
        </header>

        <!-- Admin Dashboard -->
        <div class="content-section active" id="section-admin-dashboard">
            <div class="section-header"><h1>Admin <span class="gold">Dashboard</span></h1></div>
            <div class="stats-grid" id="adminStatsGrid">
                <div class="stat-card clickable" onclick="adminNav('admin-users')">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info"><span class="stat-label">Total Users</span><span class="stat-value" id="adStatUsers">-</span></div>
                </div>
                <div class="stat-card clickable" onclick="adminNav('admin-transactions')">
                    <div class="stat-icon komisi"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info"><span class="stat-label">Total Revenue</span><span class="stat-value" id="adStatRevenue">-</span></div>
                </div>
                <div class="stat-card clickable" onclick="adminNav('admin-transactions')">
                    <div class="stat-icon" style="background:rgba(255,68,68,0.15);color:var(--danger)"><i class="fas fa-clock"></i></div>
                    <div class="stat-info"><span class="stat-label">Pending</span><span class="stat-value" id="adStatPending">-</span></div>
                </div>
                <div class="stat-card clickable" onclick="adminNav('admin-ai-stats')">
                    <div class="stat-icon referral"><i class="fas fa-robot"></i></div>
                    <div class="stat-info"><span class="stat-label">Chat Hari Ini</span><span class="stat-value" id="adStatChats">-</span></div>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon paket"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info"><span class="stat-label">Revenue Bulan Ini</span><span class="stat-value" id="adStatMonthRev">-</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-user-plus"></i></div>
                    <div class="stat-info"><span class="stat-label">User Baru Bulan Ini</span><span class="stat-value" id="adStatNewUsers">-</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon komisi"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info"><span class="stat-label">User Aktif (30 hari)</span><span class="stat-value" id="adStatActive">-</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon referral"><i class="fas fa-comments"></i></div>
                    <div class="stat-info"><span class="stat-label">Total Chat</span><span class="stat-value" id="adStatTotalChats">-</span></div>
                </div>
            </div>
        </div>

        <!-- Kelola User -->
        <div class="content-section" id="section-admin-users">
            <div class="section-header"><h1><i class="fas fa-users"></i> Kelola <span class="gold">User</span></h1></div>
            <div class="card">
                <div class="card-header">
                    <h3>Daftar User</h3>
                    <div style="display:flex;gap:8px;">
                        <select id="filterUserStatus" class="form-input-sm" onchange="loadAdminUsers()">
                            <option value="">Semua Status</option>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                            <option value="banned">Banned</option>
                        </select>
                        <select id="filterUserPaket" class="form-input-sm" onchange="loadAdminUsers()">
                            <option value="">Semua Paket</option>
                            <option value="free">Free</option>
                            <option value="basic">Basic</option>
                            <option value="premium">Premium</option>
                            <option value="ultimate">Ultimate</option>
                        </select>
                        <button onclick="exportUsers()" class="btn-sm"><i class="fas fa-download"></i> Export</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="adminUsersTable" class="data-table">
                            <thead>
                                <tr><th>Nama</th><th>Email</th><th>Kelas</th><th>Paket</th><th>Kuota</th><th>Status</th><th>Tgl Daftar</th><th>Aksi</th></tr>
                            </thead>
                            <tbody id="adminUsersBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaksi -->
        <div class="content-section" id="section-admin-transactions">
            <div class="section-header"><h1><i class="fas fa-receipt"></i> Kelola <span class="gold">Transaksi</span></h1></div>
            <div class="card">
                <div class="card-header">
                    <h3>Daftar Transaksi</h3>
                    <select id="filterTxStatus" class="form-input-sm" onchange="loadAdminTransactions()">
                        <option value="">Semua</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="adminTxTable" class="data-table">
                            <thead>
                                <tr><th>ID</th><th>User</th><th>Paket</th><th>Harga</th><th>Metode</th><th>Status</th><th>Bukti</th><th>Tanggal</th><th>Aksi</th></tr>
                            </thead>
                            <tbody id="adminTxBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Promo -->
        <div class="content-section" id="section-admin-promos">
            <div class="section-header"><h1><i class="fas fa-tags"></i> Kelola <span class="gold">Promo</span></h1></div>
            <div class="card">
                <div class="card-header"><h3>Tambah Promo Baru</h3></div>
                <div class="card-body">
                    <form id="promoForm">
                        <div class="settings-grid">
                            <div class="form-group"><label>Nama Promo</label><input type="text" name="nama_promo" class="form-input" required></div>
                            <div class="form-group"><label>Tipe Diskon</label>
                                <select name="tipe_diskon" class="form-input">
                                    <option value="persen">Persen (%)</option>
                                    <option value="nominal">Nominal (Rp)</option>
                                    <option value="bonus_kuota">Bonus Kuota</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Nilai Diskon</label><input type="number" name="nilai_diskon" class="form-input" value="0" step="0.01"></div>
                            <div class="form-group"><label>Bonus Kuota</label><input type="number" name="bonus_kuota" class="form-input" value="0"></div>
                            <div class="form-group"><label>Paket Berlaku</label>
                                <select name="paket" class="form-input">
                                    <option value="all">Semua Paket</option>
                                    <option value="basic">Basic</option>
                                    <option value="premium">Premium</option>
                                    <option value="ultimate">Ultimate</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-input" required></div>
                            <div class="form-group"><label>Tanggal Akhir</label><input type="date" name="tanggal_akhir" class="form-input" required></div>
                        </div>
                        <button type="submit" class="btn-gold" style="margin-top:15px;"><i class="fas fa-plus"></i> Buat Promo</button>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3>Daftar Promo</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="adminPromoTable" class="data-table">
                            <thead><tr><th>Nama</th><th>Tipe</th><th>Nilai</th><th>Bonus</th><th>Paket</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody id="adminPromoBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Stats -->
        <div class="content-section" id="section-admin-ai-stats">
            <div class="section-header"><h1><i class="fas fa-chart-bar"></i> Statistik <span class="gold">AI</span></h1></div>
            <div class="stats-grid stats-3">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-question-circle"></i></div><div class="stat-info"><span class="stat-label">Total Queries</span><span class="stat-value" id="aiTotalQueries">-</span></div></div>
                <div class="stat-card"><div class="stat-icon komisi"><i class="fas fa-coins"></i></div><div class="stat-info"><span class="stat-label">Total Tokens</span><span class="stat-value" id="aiTotalTokens">-</span></div></div>
                <div class="stat-card"><div class="stat-icon paket"><i class="fas fa-dollar-sign"></i></div><div class="stat-info"><span class="stat-label">Estimated Cost</span><span class="stat-value" id="aiTotalCost">-</span></div></div>
            </div>
            <div class="card">
                <div class="card-header"><h3>Usage Harian (30 hari terakhir)</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="aiStatsTable" class="data-table">
                            <thead><tr><th>Tanggal</th><th>Queries</th><th>Tokens</th><th>Est. Cost</th></tr></thead>
                            <tbody id="aiStatsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat Logs -->
        <div class="content-section" id="section-admin-chatlogs">
            <div class="section-header"><h1><i class="fas fa-comments"></i> Chat <span class="gold">Logs</span></h1></div>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="adminChatTable" class="data-table">
                            <thead><tr><th>Tanggal</th><th>User</th><th>Pertanyaan</th><th>Model</th><th>Tokens</th></tr></thead>
                            <tbody id="adminChatBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- WhatsApp -->
        <div class="content-section" id="section-admin-whatsapp">
            <div class="section-header"><h1><i class="fab fa-whatsapp"></i> WhatsApp <span class="gold">Messaging</span></h1></div>
            <div class="card">
                <div class="card-header"><h3>Kirim Pesan ke User</h3></div>
                <div class="card-body">
                    <div class="form-group"><label>Nomor WhatsApp</label><input type="tel" id="waPhone" class="form-input" placeholder="08xxxxxxxxxx"></div>
                    <div class="form-group"><label>Pesan</label><textarea id="waMessage" class="form-input" rows="4" placeholder="Ketik pesan..."></textarea></div>
                    <button onclick="sendWA()" class="btn-gold"><i class="fab fa-whatsapp"></i> Buat Link WhatsApp</button>
                    <div id="waResult" style="margin-top:15px;display:none;"></div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3>Broadcast ke Semua User</h3></div>
                <div class="card-body">
                    <div class="wa-template">
                        <h4>Template Variabel:</h4>
                        <p>{nama} - Nama user</p>
                    </div>
                    <div class="settings-grid">
                        <div class="form-group"><label>Filter Paket</label>
                            <select id="waBroadcastPaket" class="form-input">
                                <option value="">Semua</option><option value="free">Free</option><option value="basic">Basic</option><option value="premium">Premium</option><option value="ultimate">Ultimate</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Filter Status</label>
                            <select id="waBroadcastStatus" class="form-input">
                                <option value="active">Active</option><option value="">Semua</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label>Pesan Broadcast</label><textarea id="waBroadcastMsg" class="form-input" rows="4" placeholder="Halo {nama}, ada promo spesial untukmu!"></textarea></div>
                    <button onclick="broadcastWA()" class="btn-gold"><i class="fas fa-broadcast-tower"></i> Generate Broadcast Links</button>
                    <div id="broadcastResult" style="margin-top:15px;display:none;"></div>
                </div>
            </div>
        </div>

        <!-- Settings -->
        <div class="content-section" id="section-admin-settings">
            <div class="section-header"><h1><i class="fas fa-cog"></i> <span class="gold">Settings</span></h1></div>
            <div class="card">
                <div class="card-header"><h3>Pengaturan Sistem</h3></div>
                <div class="card-body">
                    <div class="settings-grid" id="settingsGrid"></div>
                    <button onclick="saveAllSettings()" class="btn-gold" style="margin-top:20px;"><i class="fas fa-save"></i> Simpan Semua</button>
                </div>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    // =========================================
    // Admin Navigation
    // =========================================
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            adminNav(this.dataset.section);
        });
    });

    function adminNav(section) {
        document.querySelectorAll('.nav-item[data-section]').forEach(i => i.classList.toggle('active', i.dataset.section === section));
        document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
        const target = document.getElementById('section-' + section);
        if (target) target.classList.add('active');
        document.getElementById('sidebar').classList.remove('active');

        switch(section) {
            case 'admin-dashboard': loadDashboardStats(); break;
            case 'admin-users': loadAdminUsers(); break;
            case 'admin-transactions': loadAdminTransactions(); break;
            case 'admin-promos': loadAdminPromos(); break;
            case 'admin-ai-stats': loadAIStats(); break;
            case 'admin-chatlogs': loadChatLogs(); break;
            case 'admin-settings': loadSettings(); break;
        }
    }

    // Sidebar toggle
    document.getElementById('toggleSidebar').addEventListener('click', () => {
        document.getElementById('sidebar').classList.toggle('active');
    });

    // Load dashboard on init
    loadDashboardStats();

    // =========================================
    // Dashboard Stats
    // =========================================
    async function loadDashboardStats() {
        try {
            const r = await fetch('../api/admin.php?action=dashboard_stats');
            const d = await r.json();
            if (d.success) {
                const s = d.stats;
                document.getElementById('adStatUsers').textContent = s.total_users;
                document.getElementById('adStatRevenue').textContent = formatRupiah(s.total_revenue);
                document.getElementById('adStatPending').textContent = s.pending_transactions;
                document.getElementById('adStatChats').textContent = s.today_chats;
                document.getElementById('adStatMonthRev').textContent = formatRupiah(s.month_revenue);
                document.getElementById('adStatNewUsers').textContent = s.new_users;
                document.getElementById('adStatActive').textContent = s.active_users;
                document.getElementById('adStatTotalChats').textContent = s.total_chats;
            }
        } catch(e) { console.error(e); }
    }

    // =========================================
    // Users
    // =========================================
    let adminUsersDT = null;
    async function loadAdminUsers() {
        const status = document.getElementById('filterUserStatus').value;
        const paket = document.getElementById('filterUserPaket').value;
        let url = '../api/admin.php?action=list_users';
        if (status) url += '&status=' + status;
        if (paket) url += '&paket=' + paket;

        try {
            const r = await fetch(url);
            const d = await r.json();
            const tbody = document.getElementById('adminUsersBody');
            tbody.innerHTML = '';
            if (d.success) {
                d.users.forEach(u => {
                    const sb = u.status === 'active' ? 'badge-success' : u.status === 'suspended' ? 'badge-warning' : 'badge-danger';
                    tbody.innerHTML += `<tr>
                        <td>${esc(u.nama)}</td><td>${esc(u.email)}</td><td>${u.level_kelas || '-'}</td>
                        <td>${ucf(u.paket)}</td><td>${u.sisa_kuota}/${u.kuota_total}</td>
                        <td><span class="badge ${sb}">${u.status}</span></td>
                        <td>${fmtDate(u.created_at)}</td>
                        <td>
                            ${u.status === 'active' ? `<button class="action-btn reject" onclick="toggleUserStatus(${u.id},'suspended')">Suspend</button>` : `<button class="action-btn approve" onclick="toggleUserStatus(${u.id},'active')">Activate</button>`}
                        </td>
                    </tr>`;
                });
            }
            if (adminUsersDT) adminUsersDT.destroy();
            if (d.users && d.users.length > 0) adminUsersDT = $('#adminUsersTable').DataTable({pageLength:10, language:{search:'Cari:'}});
        } catch(e) { console.error(e); }
    }

    async function toggleUserStatus(userId, status) {
        const fd = new FormData();
        fd.append('action','toggle_user_status');
        fd.append('user_id', userId);
        fd.append('status', status);
        try {
            const r = await fetch('../api/admin.php', {method:'POST', body: fd});
            const d = await r.json();
            Swal.fire(d.success?'Berhasil':'Error', d.message, d.success?'success':'error');
            loadAdminUsers();
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    function exportUsers() {
        fetch('../api/admin.php?action=export_users')
            .then(r => r.json())
            .then(d => {
                if (d.success && d.users.length > 0) {
                    let csv = 'Nama,Email,WhatsApp,Kelas,Paket,Kuota,Saldo,Referral,Status,Tgl Daftar\n';
                    d.users.forEach(u => {
                        csv += `"${u.nama}","${u.email}","${u.no_wa||''}","${u.level_kelas||''}","${u.paket}","${u.sisa_kuota}","${u.saldo_komisi}","${u.referral_code}","${u.status}","${u.created_at}"\n`;
                    });
                    const blob = new Blob([csv], {type:'text/csv'});
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'users_export_' + new Date().toISOString().slice(0,10) + '.csv';
                    a.click();
                }
            });
    }

    // =========================================
    // Transactions
    // =========================================
    let adminTxDT = null;
    async function loadAdminTransactions() {
        const status = document.getElementById('filterTxStatus').value;
        let url = '../api/admin.php?action=list_transactions';
        if (status) url += '&status=' + status;

        try {
            const r = await fetch(url);
            const d = await r.json();
            const tbody = document.getElementById('adminTxBody');
            tbody.innerHTML = '';
            if (d.success) {
                d.transactions.forEach(tx => {
                    const sb = tx.status==='paid'?'badge-success':tx.status==='pending'?'badge-warning':'badge-danger';
                    const bukti = tx.bukti_bayar ? `<a href="../${tx.bukti_bayar}" target="_blank" class="action-btn view">Lihat</a>` : '-';
                    let actions = '';
                    if (tx.status === 'pending') {
                        actions = `<button class="action-btn approve" onclick="approveTx(${tx.id})">Approve</button>
                                   <button class="action-btn reject" onclick="rejectTx(${tx.id})">Reject</button>`;
                    }
                    tbody.innerHTML += `<tr>
                        <td>#${tx.id}</td><td>${esc(tx.nama)}</td><td>${ucf(tx.paket)}</td>
                        <td>${formatRupiah(tx.harga)}</td><td>${ucf(tx.metode_pembayaran)}</td>
                        <td><span class="badge ${sb}">${ucf(tx.status)}</span></td>
                        <td>${bukti}</td><td>${fmtDate(tx.tgl_transaksi)}</td><td>${actions}</td>
                    </tr>`;
                });
            }
            if (adminTxDT) adminTxDT.destroy();
            if (d.transactions && d.transactions.length > 0) adminTxDT = $('#adminTxTable').DataTable({pageLength:10, order:[[0,'desc']], language:{search:'Cari:'}});
        } catch(e) { console.error(e); }
    }

    async function approveTx(txId) {
        const c = await Swal.fire({title:'Approve transaksi #'+txId+'?',icon:'question',showCancelButton:true,confirmButtonText:'Approve',confirmButtonColor:'#00C851'});
        if (!c.isConfirmed) return;
        const fd = new FormData(); fd.append('action','approve_transaction'); fd.append('transaction_id',txId);
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            Swal.fire(d.success?'Berhasil':'Error',d.message,d.success?'success':'error');
            loadAdminTransactions(); loadDashboardStats();
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    async function rejectTx(txId) {
        const c = await Swal.fire({title:'Tolak transaksi #'+txId+'?',input:'text',inputPlaceholder:'Alasan penolakan...',showCancelButton:true,confirmButtonText:'Tolak',confirmButtonColor:'#FF4444'});
        if (!c.isConfirmed) return;
        const fd = new FormData(); fd.append('action','reject_transaction'); fd.append('transaction_id',txId); fd.append('alasan',c.value||'');
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            Swal.fire(d.success?'Berhasil':'Error',d.message,d.success?'success':'error');
            loadAdminTransactions();
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    // =========================================
    // Promos
    // =========================================
    let adminPromoDT = null;
    async function loadAdminPromos() {
        try {
            const r = await fetch('../api/admin.php?action=list_promos');
            const d = await r.json();
            const tbody = document.getElementById('adminPromoBody');
            tbody.innerHTML = '';
            if (d.success) {
                d.promos.forEach(p => {
                    const active = p.is_active == 1;
                    tbody.innerHTML += `<tr>
                        <td>${esc(p.nama_promo)}</td><td>${ucf(p.tipe_diskon)}</td><td>${p.nilai_diskon}</td>
                        <td>${p.bonus_kuota}</td><td>${ucf(p.paket)}</td>
                        <td>${fmtDate(p.tanggal_mulai)} - ${fmtDate(p.tanggal_akhir)}</td>
                        <td><span class="badge ${active?'badge-success':'badge-danger'}">${active?'Aktif':'Nonaktif'}</span></td>
                        <td><button class="action-btn ${active?'reject':'approve'}" onclick="togglePromo(${p.id})">${active?'Nonaktifkan':'Aktifkan'}</button></td>
                    </tr>`;
                });
            }
            if (adminPromoDT) adminPromoDT.destroy();
            if (d.promos && d.promos.length > 0) adminPromoDT = $('#adminPromoTable').DataTable({pageLength:10, language:{search:'Cari:'}});
        } catch(e) { console.error(e); }
    }

    document.getElementById('promoForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append('action','create_promo');
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            if (d.success) { Swal.fire('Berhasil!',d.message,'success'); this.reset(); loadAdminPromos(); }
            else Swal.fire('Error',d.message,'error');
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    });

    async function togglePromo(id) {
        const fd = new FormData(); fd.append('action','toggle_promo'); fd.append('id',id);
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            Swal.fire(d.success?'Berhasil':'Error',d.message,d.success?'success':'error');
            loadAdminPromos();
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    // =========================================
    // AI Stats
    // =========================================
    async function loadAIStats() {
        try {
            const r = await fetch('../api/admin.php?action=ai_stats');
            const d = await r.json();
            if (d.success) {
                document.getElementById('aiTotalQueries').textContent = d.totals.total_queries.toLocaleString();
                document.getElementById('aiTotalTokens').textContent = d.totals.total_tokens.toLocaleString();
                document.getElementById('aiTotalCost').textContent = '$' + d.totals.estimated_cost.toFixed(4);
                const tbody = document.getElementById('aiStatsBody');
                tbody.innerHTML = '';
                d.daily.forEach(day => {
                    tbody.innerHTML += `<tr><td>${fmtDate(day.tanggal)}</td><td>${day.total_queries}</td><td>${Number(day.total_tokens).toLocaleString()}</td><td>$${Number(day.estimated_cost).toFixed(4)}</td></tr>`;
                });
            }
        } catch(e) { console.error(e); }
    }

    // =========================================
    // Chat Logs
    // =========================================
    let adminChatDT = null;
    async function loadChatLogs() {
        try {
            const r = await fetch('../api/admin.php?action=all_chat_logs&limit=200');
            const d = await r.json();
            const tbody = document.getElementById('adminChatBody');
            tbody.innerHTML = '';
            if (d.success) {
                d.logs.forEach(log => {
                    tbody.innerHTML += `<tr><td>${fmtDate(log.tgl)}</td><td>${esc(log.nama)}</td><td>${esc(log.pertanyaan.substring(0,100))}${log.pertanyaan.length>100?'...':''}</td><td>${log.model_used}</td><td>${log.token_used}</td></tr>`;
                });
            }
            if (adminChatDT) adminChatDT.destroy();
            if (d.logs && d.logs.length > 0) adminChatDT = $('#adminChatTable').DataTable({pageLength:20, order:[[0,'desc']], language:{search:'Cari:'}});
        } catch(e) { console.error(e); }
    }

    // =========================================
    // WhatsApp
    // =========================================
    async function sendWA() {
        const phone = document.getElementById('waPhone').value.trim();
        const message = document.getElementById('waMessage').value.trim();
        if (!phone || !message) { Swal.fire('Error','Nomor dan pesan harus diisi','error'); return; }
        const fd = new FormData(); fd.append('action','wa_send'); fd.append('phone',phone); fd.append('message',message);
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            if (d.success) {
                document.getElementById('waResult').style.display = 'block';
                document.getElementById('waResult').innerHTML = `<a href="${d.wa_url}" target="_blank" class="btn-gold"><i class="fab fa-whatsapp"></i> Buka WhatsApp</a>`;
            }
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    async function broadcastWA() {
        const message = document.getElementById('waBroadcastMsg').value.trim();
        if (!message) { Swal.fire('Error','Pesan tidak boleh kosong','error'); return; }
        const fd = new FormData();
        fd.append('action','wa_broadcast');
        fd.append('message', message);
        fd.append('filter_paket', document.getElementById('waBroadcastPaket').value);
        fd.append('filter_status', document.getElementById('waBroadcastStatus').value);
        try {
            const r = await fetch('../api/admin.php',{method:'POST',body:fd});
            const d = await r.json();
            if (d.success) {
                let html = `<p>Total: <strong>${d.total}</strong> user</p><div style="max-height:300px;overflow-y:auto;margin-top:10px;">`;
                d.links.forEach(l => {
                    html += `<div style="display:flex;align-items:center;justify-content:space-between;padding:8px;border-bottom:1px solid var(--card-border);">
                        <span>${esc(l.nama)} (${l.phone})</span>
                        <a href="${l.wa_url}" target="_blank" class="action-btn approve"><i class="fab fa-whatsapp"></i> Kirim</a>
                    </div>`;
                });
                html += '</div>';
                document.getElementById('broadcastResult').style.display = 'block';
                document.getElementById('broadcastResult').innerHTML = html;
            }
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    // =========================================
    // Settings
    // =========================================
    let settingsData = [];
    async function loadSettings() {
        try {
            const r = await fetch('../api/admin.php?action=get_settings');
            const d = await r.json();
            if (d.success) {
                settingsData = d.settings;
                const grid = document.getElementById('settingsGrid');
                grid.innerHTML = '';
                const labels = {
                    'kuota_basic':'Kuota Basic','kuota_premium':'Kuota Premium','kuota_ultimate':'Kuota Ultimate',
                    'harga_basic':'Harga Basic (Rp)','harga_premium':'Harga Premium (Rp)','harga_ultimate':'Harga Ultimate (Rp)',
                    'komisi_persen':'Komisi Referral (%)','demo_kuota':'Demo Kuota','demo_durasi_hari':'Demo Durasi (hari)'
                };
                d.settings.forEach(s => {
                    grid.innerHTML += `<div class="setting-item">
                        <label>${labels[s.setting_key] || s.setting_key}</label>
                        <input type="text" class="form-input-sm setting-input" data-key="${s.setting_key}" value="${s.setting_value}">
                    </div>`;
                });
            }
        } catch(e) { console.error(e); }
    }

    async function saveAllSettings() {
        const inputs = document.querySelectorAll('.setting-input');
        let promises = [];
        inputs.forEach(input => {
            const fd = new FormData();
            fd.append('action','update_settings');
            fd.append('setting_key', input.dataset.key);
            fd.append('setting_value', input.value);
            promises.push(fetch('../api/admin.php',{method:'POST',body:fd}));
        });
        try {
            await Promise.all(promises);
            Swal.fire('Berhasil!','Semua settings berhasil disimpan','success');
        } catch(e) { Swal.fire('Error','Terjadi kesalahan','error'); }
    }

    // =========================================
    // Utility
    // =========================================
    function formatRupiah(a) { return 'Rp ' + Number(a).toLocaleString('id-ID'); }
    function fmtDate(d) { if(!d) return '-'; return new Date(d).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}); }
    function ucf(s) { return s ? s.charAt(0).toUpperCase()+s.slice(1) : ''; }
    function esc(t) { const d=document.createElement('div'); d.textContent=t; return d.innerHTML; }
    </script>
</body>
</html>
