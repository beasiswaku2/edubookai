<?php
require_once __DIR__ . '/../confiq.php';
requireLogin();
$user = getCurrentUser();
if (!$user) {
    header('Location: ../login.php');
    exit;
}
if ($user['role'] === 'admin') {
    header('Location: ../admin/index.php');
    exit;
}

// Get referral stats
$db = getDB();
$stmt = $db->prepare("SELECT COUNT(*) as total_referral, COALESCE(SUM(komisi), 0) as total_komisi FROM referral WHERE user_id = ?");
$stmt->execute([$user['id']]);
$refStats = $stmt->fetch();

// Get active promo
$today = date('Y-m-d');
$stmt = $db->prepare("SELECT * FROM promo WHERE is_active = 1 AND tanggal_mulai <= ? AND tanggal_akhir >= ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$today, $today]);
$activePromo = $stmt->fetch();

$initial = getInitial($user['nama']);
$quotaPercent = $user['kuota_total'] > 0 ? round(($user['sisa_kuota'] / $user['kuota_total']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Edubook AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <div class="user-avatar" id="userAvatarSidebar">
                <?php if ($user['foto_profil']): ?>
                    <img src="../<?= htmlspecialchars($user['foto_profil']) ?>" alt="Avatar">
                <?php else: ?>
                    <span class="initial"><?= $initial ?></span>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
                <span>Kelas <?= htmlspecialchars($user['level_kelas'] ?? '-') ?> | <?= ucfirst($user['paket']) ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">Menu</span>
                <a href="#" class="nav-item active" data-section="overview">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="#" class="nav-item" data-section="chatbot">
                    <i class="fas fa-robot"></i> Chatbot AI
                </a>
                <a href="#" class="nav-item" data-section="referral">
                    <i class="fas fa-users"></i> Referral
                </a>
                <a href="#" class="nav-item" data-section="history">
                    <i class="fas fa-history"></i> Riwayat Chat
                </a>
            </div>
            <div class="nav-section">
                <span class="nav-label">Akun</span>
                <a href="#" class="nav-item" data-section="beli-kuota">
                    <i class="fas fa-shopping-cart"></i> Beli Kuota
                </a>
                <a href="#" class="nav-item" data-section="profil">
                    <i class="fas fa-user-cog"></i> Profil
                </a>
            </div>
        </nav>

        <div class="sidebar-footer">
            <a href="../logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <header class="topbar">
            <button class="hamburger-dash" id="toggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-right">
                <div class="quota-badge">
                    <i class="fas fa-coins"></i>
                    <span id="topbarQuota"><?= $user['sisa_kuota'] ?></span> kuota
                </div>
                <div class="user-menu">
                    <span><?= htmlspecialchars($user['nama']) ?></span>
                </div>
            </div>
        </header>

        <!-- Section: Overview -->
        <div class="content-section active" id="section-overview">
            <div class="section-header">
                <h1>Selamat Datang, <span class="gold"><?= htmlspecialchars(explode(' ', $user['nama'])[0]) ?></span>!</h1>
                <p>Siap belajar hari ini?</p>
            </div>

            <?php if ($activePromo): ?>
            <div class="promo-banner">
                <div class="promo-content">
                    <i class="fas fa-tags"></i>
                    <div>
                        <strong><?= htmlspecialchars($activePromo['nama_promo']) ?></strong>
                        <span>
                            <?php if ($activePromo['tipe_diskon'] === 'persen'): ?>
                                Diskon <?= $activePromo['nilai_diskon'] ?>%
                            <?php elseif ($activePromo['tipe_diskon'] === 'nominal'): ?>
                                Diskon <?= formatRupiah($activePromo['nilai_diskon']) ?>
                            <?php else: ?>
                                Bonus <?= $activePromo['bonus_kuota'] ?> kuota
                            <?php endif; ?>
                            - Berlaku sampai <?= date('d M Y', strtotime($activePromo['tanggal_akhir'])) ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Sisa Kuota</span>
                        <span class="stat-value" id="statQuota"><?= $user['sisa_kuota'] ?></span>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $quotaPercent ?>%"></div>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon komisi"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Saldo Komisi</span>
                        <span class="stat-value"><?= formatRupiah($user['saldo_komisi']) ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon referral"><i class="fas fa-user-plus"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Total Referral</span>
                        <span class="stat-value"><?= $refStats['total_referral'] ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon paket"><i class="fas fa-crown"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Paket Saat Ini</span>
                        <span class="stat-value"><?= ucfirst($user['paket']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Quick Chat -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-robot"></i> Quick Chat</h3>
                </div>
                <div class="card-body">
                    <div class="quick-chat-input">
                        <input type="text" id="quickChatInput" placeholder="Tanya sesuatu... (tekan Enter)" class="form-input">
                        <button onclick="quickChat()" class="btn-gold"><i class="fas fa-paper-plane"></i></button>
                    </div>
                    <div id="quickChatResult" class="quick-chat-result" style="display:none;"></div>
                </div>
            </div>

            <!-- Referral Box -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-gift"></i> Kode Referral Kamu</h3>
                </div>
                <div class="card-body">
                    <div class="referral-box">
                        <div class="referral-code-display">
                            <span id="referralCode"><?= htmlspecialchars($user['referral_code']) ?></span>
                            <button onclick="copyReferralCode()" class="btn-copy" title="Copy"><i class="fas fa-copy"></i></button>
                        </div>
                        <a href="https://wa.me/?text=<?= rawurlencode('Hai! Yuk belajar pakai Edubook AI. Daftar gratis dengan kode referral saya: ' . $user['referral_code'] . ' dan dapatkan 50 pertanyaan gratis!') ?>" target="_blank" class="btn-wa">
                            <i class="fab fa-whatsapp"></i> Share via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Chatbot AI -->
        <div class="content-section" id="section-chatbot">
            <div class="section-header">
                <h1><i class="fas fa-robot"></i> Chatbot <span class="gold">AI</span></h1>
                <div class="chat-controls">
                    <button id="soundToggle" class="btn-icon" title="Toggle Sound"><i class="fas fa-volume-up"></i></button>
                    <span class="quota-badge"><i class="fas fa-coins"></i> <span id="chatQuota"><?= $user['sisa_kuota'] ?></span></span>
                    <span class="kelas-badge"><i class="fas fa-graduation-cap"></i> Kelas <span id="kelasDisplay"><?= $user['level_kelas'] ?? '1' ?></span></span>
                </div>
            </div>

            <div class="chat-selectors">
                <div class="selector-group">
                    <label>Kelas:</label>
                    <select id="selectKelas" class="form-select">
                        <?php for ($i = 1; $i <= 6; $i++): ?>
                        <option value="<?= $i ?>" <?= ($user['level_kelas'] == $i) ? 'selected' : '' ?>>Kelas <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="selector-group">
                    <label>Mata Pelajaran:</label>
                    <select id="selectMapel" class="form-select">
                        <option value="Umum">Umum</option>
                        <option value="Bahasa Indonesia">Bahasa Indonesia</option>
                        <option value="Matematika">Matematika</option>
                        <option value="IPA">IPA</option>
                        <option value="IPS">IPS</option>
                        <option value="PAI">PAI</option>
                        <option value="PKn">PKn</option>
                        <option value="Seni Budaya">Seni Budaya</option>
                        <option value="PJOK">PJOK</option>
                        <option value="Bahasa Inggris">Bahasa Inggris</option>
                        <option value="Informatika">Informatika</option>
                    </select>
                </div>
            </div>

            <div class="chat-container" id="chatContainer">
                <div class="chat-welcome">
                    <div class="chat-avatar-lg"><i class="fas fa-robot"></i></div>
                    <h3>Halo, <?= htmlspecialchars(explode(' ', $user['nama'])[0]) ?>! 👋</h3>
                    <p>Aku Edubook AI, asisten belajarmu. Tanya apa saja tentang pelajaran SD!</p>
                </div>
            </div>

            <!-- Emoji Picker -->
            <div class="emoji-picker" id="emojiPicker" style="display:none;">
                <div class="emoji-tabs">
                    <button class="emoji-tab active" data-category="smileys">😊</button>
                    <button class="emoji-tab" data-category="hand">👋</button>
                    <button class="emoji-tab" data-category="objects">📚</button>
                    <button class="emoji-tab" data-category="symbols">✅</button>
                    <button class="emoji-tab" data-category="nature">🌱</button>
                </div>
                <div class="emoji-grid" id="emojiGrid"></div>
            </div>

            <!-- Attachment Preview -->
            <div class="attachment-preview" id="attachmentPreview" style="display:none;">
                <img id="attachmentImg" src="" alt="Preview">
                <span id="attachmentName"></span>
                <button onclick="removeAttachment()" class="btn-remove"><i class="fas fa-times"></i></button>
            </div>

            <!-- Chat Input -->
            <div class="chat-input-area">
                <div class="chat-toolbar">
                    <button onclick="toggleEmojiPicker()" class="toolbar-btn" title="Emoji"><i class="fas fa-smile"></i></button>
                    <button onclick="document.getElementById('fileInput').click()" class="toolbar-btn" title="Lampirkan File"><i class="fas fa-paperclip"></i></button>
                    <button onclick="document.getElementById('cameraInput').click()" class="toolbar-btn" title="Kamera"><i class="fas fa-camera"></i></button>
                    <button onclick="document.getElementById('imageInput').click()" class="toolbar-btn" title="Kirim Gambar"><i class="fas fa-image"></i></button>
                </div>
                <div class="chat-input-wrapper">
                    <input type="text" id="chatInput" placeholder="Ketik pertanyaan..." class="chat-input" autocomplete="off">
                    <button onclick="sendChat()" id="sendBtn" class="btn-send"><i class="fas fa-paper-plane"></i></button>
                </div>
                <input type="file" id="fileInput" accept=".pdf,.doc,.docx,.txt,.xlsx" style="display:none" onchange="handleFileSelect(this)">
                <input type="file" id="cameraInput" accept="image/*" capture="camera" style="display:none" onchange="handleImageSelect(this)">
                <input type="file" id="imageInput" accept="image/*" style="display:none" onchange="handleImageSelect(this)">
            </div>
        </div>

        <!-- Section: Referral -->
        <div class="content-section" id="section-referral">
            <div class="section-header">
                <h1><i class="fas fa-users"></i> Program <span class="gold">Referral</span></h1>
            </div>

            <div class="stats-grid stats-3">
                <div class="stat-card">
                    <div class="stat-icon referral"><i class="fas fa-user-plus"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Total Referral</span>
                        <span class="stat-value" id="refTotalReferral">-</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon komisi"><i class="fas fa-coins"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Total Komisi</span>
                        <span class="stat-value" id="refTotalKomisi">-</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info">
                        <span class="stat-label">Saldo Tersedia</span>
                        <span class="stat-value" id="refSaldo">-</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-link"></i> Kode Referral</h3>
                </div>
                <div class="card-body">
                    <div class="referral-box">
                        <div class="referral-code-display">
                            <span><?= htmlspecialchars($user['referral_code']) ?></span>
                            <button onclick="copyReferralCode()" class="btn-copy"><i class="fas fa-copy"></i> Copy</button>
                        </div>
                        <a href="https://wa.me/?text=<?= rawurlencode('Hai! Yuk belajar pakai Edubook AI. Daftar gratis dengan kode referral saya: ' . $user['referral_code'] . ' dan dapatkan 50 pertanyaan gratis!') ?>" target="_blank" class="btn-wa">
                            <i class="fab fa-whatsapp"></i> Share via WhatsApp
                        </a>
                    </div>
                    <div class="referral-rules">
                        <h4>Aturan Program Referral:</h4>
                        <ul>
                            <li>Dapatkan komisi <strong>10%</strong> dari setiap pembelian paket oleh teman yang kamu ajak</li>
                            <li>Saldo komisi bisa digunakan untuk membeli paket</li>
                            <li>Tidak ada batas jumlah referral</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Daftar Referral</h3>
                    <div class="filter-date">
                        <input type="date" id="refStartDate" class="form-input-sm">
                        <span>-</span>
                        <input type="date" id="refEndDate" class="form-input-sm">
                        <button onclick="loadReferrals()" class="btn-sm">Filter</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="referralTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Tgl Gabung</th>
                                    <th>Status</th>
                                    <th>Paket</th>
                                    <th>Komisi</th>
                                </tr>
                            </thead>
                            <tbody id="referralTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Riwayat Chat -->
        <div class="content-section" id="section-history">
            <div class="section-header">
                <h1><i class="fas fa-history"></i> Riwayat <span class="gold">Chat</span></h1>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="historyTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Pertanyaan</th>
                                    <th>Jawaban (Ringkasan)</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Beli Kuota -->
        <div class="content-section" id="section-beli-kuota">
            <div class="section-header">
                <h1><i class="fas fa-shopping-cart"></i> Beli <span class="gold">Kuota</span></h1>
            </div>

            <div class="pricing-cards">
                <div class="price-card" onclick="buyPackage('basic')">
                    <h3>Basic</h3>
                    <div class="price">Rp 50.000<span>/bulan</span></div>
                    <ul>
                        <li><i class="fas fa-check"></i> 1.000 pertanyaan</li>
                        <li><i class="fas fa-check"></i> Semua mata pelajaran</li>
                        <li><i class="fas fa-check"></i> Upload foto soal</li>
                    </ul>
                    <button class="btn-gold btn-block">Beli Basic</button>
                </div>
                <div class="price-card popular" onclick="buyPackage('premium')">
                    <div class="popular-tag">Populer</div>
                    <h3>Premium</h3>
                    <div class="price">Rp 100.000<span>/bulan</span></div>
                    <ul>
                        <li><i class="fas fa-check"></i> 2.000 pertanyaan</li>
                        <li><i class="fas fa-check"></i> Semua mata pelajaran</li>
                        <li><i class="fas fa-check"></i> Prioritas response</li>
                    </ul>
                    <button class="btn-gold btn-block">Beli Premium</button>
                </div>
                <div class="price-card" onclick="buyPackage('ultimate')">
                    <h3>Ultimate</h3>
                    <div class="price">Rp 150.000<span>/bulan</span></div>
                    <ul>
                        <li><i class="fas fa-check"></i> 3.000 pertanyaan</li>
                        <li><i class="fas fa-check"></i> Semua mata pelajaran</li>
                        <li><i class="fas fa-check"></i> Support eksklusif</li>
                    </ul>
                    <button class="btn-gold btn-block">Beli Ultimate</button>
                </div>
            </div>

            <?php if ($user['saldo_komisi'] > 0): ?>
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3><i class="fas fa-wallet"></i> Bayar dengan Komisi</h3>
                </div>
                <div class="card-body">
                    <p>Saldo komisi Anda: <strong class="gold"><?= formatRupiah($user['saldo_komisi']) ?></strong></p>
                    <div class="komisi-buttons">
                        <button onclick="buyWithKomisi('basic')" class="btn-outline-gold">Basic (Rp 50.000)</button>
                        <button onclick="buyWithKomisi('premium')" class="btn-outline-gold">Premium (Rp 100.000)</button>
                        <button onclick="buyWithKomisi('ultimate')" class="btn-outline-gold">Ultimate (Rp 150.000)</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3><i class="fas fa-receipt"></i> Riwayat Transaksi</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="transactionTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Paket</th>
                                    <th>Harga</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="transactionTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Profil -->
        <div class="content-section" id="section-profil">
            <div class="section-header">
                <h1><i class="fas fa-user-cog"></i> <span class="gold">Profil</span></h1>
            </div>

            <div class="profile-header-card">
                <div class="profile-cover"></div>
                <div class="profile-avatar-section">
                    <div class="profile-avatar-lg" id="profileAvatar">
                        <?php if ($user['foto_profil']): ?>
                            <img src="../<?= htmlspecialchars($user['foto_profil']) ?>" alt="Avatar" id="profileAvatarImg">
                        <?php else: ?>
                            <span class="initial-lg"><?= $initial ?></span>
                        <?php endif; ?>
                        <label for="uploadPhoto" class="avatar-upload-btn"><i class="fas fa-camera"></i></label>
                        <input type="file" id="uploadPhoto" accept="image/*" style="display:none" onchange="uploadProfilePhoto(this)">
                    </div>
                    <div class="profile-name">
                        <h2><?= htmlspecialchars($user['nama']) ?></h2>
                        <span><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                </div>
            </div>

            <div class="profile-grid">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> Detail Akun</h3>
                    </div>
                    <div class="card-body">
                        <div class="detail-row">
                            <span class="detail-label">Nama</span>
                            <span class="detail-value"><?= htmlspecialchars($user['nama']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Email</span>
                            <span class="detail-value"><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">No. WhatsApp</span>
                            <span class="detail-value"><?= htmlspecialchars($user['no_wa'] ?? '-') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Kelas</span>
                            <span class="detail-value">Kelas <?= htmlspecialchars($user['level_kelas'] ?? '-') ?> SD</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Tanggal Gabung</span>
                            <span class="detail-value"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Kode Referral</span>
                            <span class="detail-value gold"><?= htmlspecialchars($user['referral_code']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-edit"></i> Edit Profil</h3>
                    </div>
                    <div class="card-body">
                        <form id="editProfileForm">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" class="form-input" value="<?= htmlspecialchars($user['nama']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>No. WhatsApp</label>
                                <input type="tel" name="no_wa" class="form-input" value="<?= htmlspecialchars($user['no_wa'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="form-group">
                                <label>Kelas</label>
                                <select name="level_kelas" class="form-input">
                                    <?php for ($i = 1; $i <= 6; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($user['level_kelas'] == $i) ? 'selected' : '' ?>>Kelas <?= $i ?> SD</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn-gold">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3><i class="fas fa-crown"></i> Info Paket & Kuota</h3>
                </div>
                <div class="card-body">
                    <div class="detail-row">
                        <span class="detail-label">Paket</span>
                        <span class="detail-value badge-paket"><?= ucfirst($user['paket']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Kuota</span>
                        <span class="detail-value"><?= $user['sisa_kuota'] ?> / <?= $user['kuota_total'] ?></span>
                    </div>
                    <div class="progress-bar-lg">
                        <div class="progress-fill-lg" style="width: <?= $quotaPercent ?>%"></div>
                    </div>
                    <?php if ($user['tanggal_reset']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Reset Kuota</span>
                        <span class="detail-value"><?= date('d M Y', strtotime($user['tanggal_reset'])) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Chat Detail Modal -->
    <div class="modal" id="chatDetailModal">
        <div class="modal-overlay" onclick="closeModal('chatDetailModal')"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detail Chat</h3>
                <button onclick="closeModal('chatDetailModal')" class="modal-close"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" id="chatDetailBody">
            </div>
            <div class="modal-footer">
                <button onclick="speakText(document.getElementById('chatDetailBody').innerText)" class="btn-outline-gold"><i class="fas fa-volume-up"></i> Dengarkan</button>
                <button onclick="closeModal('chatDetailModal')" class="btn-gold">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Upload Bukti Modal -->
    <div class="modal" id="uploadBuktiModal">
        <div class="modal-overlay" onclick="closeModal('uploadBuktiModal')"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Upload Bukti Transfer</h3>
                <button onclick="closeModal('uploadBuktiModal')" class="modal-close"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="invoice-info" id="invoiceInfo"></div>
                <form id="uploadBuktiForm">
                    <input type="hidden" id="uploadTxId" value="">
                    <div class="form-group">
                        <label>Upload Bukti Pembayaran</label>
                        <input type="file" id="buktiFile" accept="image/*" class="form-input" required>
                    </div>
                    <button type="submit" class="btn-gold btn-block">
                        <i class="fas fa-upload"></i> Upload Bukti
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        // Global user data
        const USER = {
            id: <?= $user['id'] ?>,
            nama: '<?= addslashes($user['nama']) ?>',
            kelas: '<?= addslashes($user['level_kelas'] ?? '1') ?>',
            paket: '<?= $user['paket'] ?>',
            sisa_kuota: <?= $user['sisa_kuota'] ?>,
            referral_code: '<?= addslashes($user['referral_code']) ?>'
        };
    </script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
