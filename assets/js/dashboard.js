/**
 * Edubook AI - Dashboard JavaScript
 * Handles all dashboard interactions
 */

let currentAttachment = null;
let soundEnabled = true;
let chatHistoryDT = null;
let referralDT = null;
let transactionDT = null;

// =========================================
// Initialization
// =========================================
document.addEventListener('DOMContentLoaded', function () {
    initNavigation();
    initChatInput();
    initEmojiPicker();
    initEditProfile();
    initUploadBukti();
    initSidebar();

    // Load initial data based on hash
    const hash = window.location.hash.replace('#', '');
    if (hash) {
        switchSection(hash);
    }
});

// =========================================
// Navigation
// =========================================
function initNavigation() {
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const section = this.dataset.section;
            switchSection(section);
        });
    });
}

function switchSection(section) {
    // Update nav
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.classList.toggle('active', item.dataset.section === section);
    });

    // Update content
    document.querySelectorAll('.content-section').forEach(sec => {
        sec.classList.remove('active');
    });
    const target = document.getElementById('section-' + section);
    if (target) {
        target.classList.add('active');
    }

    // Load section data
    switch (section) {
        case 'referral':
            loadReferralStats();
            loadReferrals();
            break;
        case 'history':
            loadChatHistory();
            break;
        case 'beli-kuota':
            loadTransactions();
            break;
    }

    // Close mobile sidebar
    document.getElementById('sidebar').classList.remove('active');

    window.location.hash = section;
}

// =========================================
// Sidebar Toggle (Mobile)
// =========================================
function initSidebar() {
    const toggle = document.getElementById('toggleSidebar');
    if (toggle) {
        toggle.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
        });
    }
}

// =========================================
// Chat Functionality
// =========================================
function initChatInput() {
    const input = document.getElementById('chatInput');
    if (input) {
        input.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                sendChat();
            }
        });
    }

    // Kelas selector update display
    const selectKelas = document.getElementById('selectKelas');
    if (selectKelas) {
        selectKelas.addEventListener('change', function () {
            document.getElementById('kelasDisplay').textContent = this.value;
        });
    }
}

async function sendChat() {
    const input = document.getElementById('chatInput');
    const question = input.value.trim();

    if (!question && !currentAttachment) return;

    const container = document.getElementById('chatContainer');
    const kelas = document.getElementById('selectKelas').value;
    const mapel = document.getElementById('selectMapel').value;

    // Remove welcome message
    const welcome = container.querySelector('.chat-welcome');
    if (welcome) welcome.remove();

    // Add user message
    addChatMessage('user', question || '(Gambar/File terlampir)', new Date());
    input.value = '';

    // Show typing indicator
    const typingEl = addTypingIndicator();

    // Prepare form data
    const formData = new FormData();
    formData.append('question', question);
    formData.append('kelas', kelas);
    formData.append('mapel', mapel);

    if (currentAttachment) {
        formData.append('attachment', currentAttachment);
        removeAttachment();
    }

    // Disable send button
    document.getElementById('sendBtn').disabled = true;

    try {
        const response = await fetch('../api/ai_chat.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        // Remove typing indicator
        typingEl.remove();

        if (data.success) {
            addChatMessage('ai', data.answer, new Date());
            updateQuotaDisplay(data.remaining_quota);

            if (soundEnabled) {
                // Play a brief notification sound or TTS
            }
        } else {
            addChatMessage('ai', data.message || 'Maaf, terjadi kesalahan.', new Date());
            if (data.remaining_quota !== undefined) {
                updateQuotaDisplay(data.remaining_quota);
            }
        }
    } catch (error) {
        typingEl.remove();
        addChatMessage('ai', 'Maaf, terjadi kesalahan koneksi. Silakan coba lagi.', new Date());
    } finally {
        document.getElementById('sendBtn').disabled = false;
    }
}

function addChatMessage(type, content, time) {
    const container = document.getElementById('chatContainer');
    const timeStr = time.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    const msgEl = document.createElement('div');
    msgEl.className = 'chat-message ' + type;

    const avatarIcon = type === 'ai' ? '<i class="fas fa-robot"></i>' : '<i class="fas fa-user"></i>';

    // Format content - convert markdown-like formatting to HTML
    let formattedContent = content;
    if (type === 'ai') {
        formattedContent = formatAIResponse(content);
    } else {
        formattedContent = escapeHtml(content);
    }

    let actionsHtml = '';
    if (type === 'ai') {
        actionsHtml = `
            <div class="msg-actions">
                <button onclick="speakText(this.closest('.chat-message').querySelector('.msg-text').textContent)">
                    <i class="fas fa-volume-up"></i> Dengarkan
                </button>
                <button onclick="copyText(this.closest('.chat-message').querySelector('.msg-text').textContent)">
                    <i class="fas fa-copy"></i> Salin
                </button>
            </div>
        `;
    }

    msgEl.innerHTML = `
        <div class="msg-avatar">${avatarIcon}</div>
        <div class="msg-content">
            <div class="msg-text">${formattedContent}</div>
            <div class="msg-time">${timeStr}</div>
            ${actionsHtml}
        </div>
    `;

    container.appendChild(msgEl);
    container.scrollTop = container.scrollHeight;
}

function addTypingIndicator() {
    const container = document.getElementById('chatContainer');
    const el = document.createElement('div');
    el.className = 'chat-message ai';
    el.innerHTML = `
        <div class="msg-avatar"><i class="fas fa-robot"></i></div>
        <div class="msg-content">
            <div class="typing-indicator">
                <span></span><span></span><span></span>
            </div>
        </div>
    `;
    container.appendChild(el);
    container.scrollTop = container.scrollHeight;
    return el;
}

function formatAIResponse(text) {
    // Escape HTML first
    let formatted = escapeHtml(text);

    // Bold: **text**
    formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');

    // Line breaks
    formatted = formatted.replace(/\n/g, '<br>');

    return formatted;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function updateQuotaDisplay(quota) {
    document.getElementById('topbarQuota').textContent = quota;
    const chatQuota = document.getElementById('chatQuota');
    if (chatQuota) chatQuota.textContent = quota;
    const statQuota = document.getElementById('statQuota');
    if (statQuota) statQuota.textContent = quota;
    USER.sisa_kuota = quota;
}

// Quick Chat
async function quickChat() {
    const input = document.getElementById('quickChatInput');
    const question = input.value.trim();
    if (!question) return;

    const resultEl = document.getElementById('quickChatResult');
    resultEl.style.display = 'block';
    resultEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sedang memproses...';

    try {
        const formData = new FormData();
        formData.append('question', question);
        formData.append('kelas', USER.kelas);
        formData.append('mapel', 'Umum');

        const response = await fetch('../api/ai_chat.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            resultEl.innerHTML = formatAIResponse(data.answer);
            updateQuotaDisplay(data.remaining_quota);
        } else {
            resultEl.innerHTML = '<span style="color: var(--danger)">' + escapeHtml(data.message) + '</span>';
        }
    } catch (error) {
        resultEl.innerHTML = '<span style="color: var(--danger)">Terjadi kesalahan koneksi.</span>';
    }

    input.value = '';
}

// =========================================
// Emoji Picker
// =========================================
const emojis = {
    smileys: ['😊', '😄', '😍', '🤔', '😅', '😂', '🥰', '😎', '🤩', '😇', '🥳', '😜', '🤗', '😌', '🙏', '💪'],
    hand: ['👋', '👍', '👎', '👏', '🤝', '✌️', '🤞', '👆', '👇', '👈', '👉', '🖐️', '✋', '🤚', '🤙', '💅'],
    objects: ['📚', '📖', '✏️', '📝', '🎓', '💡', '🔬', '🗺️', '🖥️', '📐', '📏', '🎨', '🎵', '⚽', '🏀', '🎯'],
    symbols: ['✅', '❌', '⭐', '❤️', '💯', '🔥', '✨', '💎', '🏆', '🎉', '🎊', '⚡', '🌟', '💫', '🔔', '📌'],
    nature: ['🌱', '🌻', '🌈', '☀️', '🌙', '⭐', '🐾', '🦋', '🐛', '🌍', '🌊', '🏔️', '🌸', '🍀', '🌺', '🐶']
};

function initEmojiPicker() {
    loadEmojis('smileys');

    document.querySelectorAll('.emoji-tab').forEach(tab => {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.emoji-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            loadEmojis(this.dataset.category);
        });
    });
}

function loadEmojis(category) {
    const grid = document.getElementById('emojiGrid');
    if (!grid) return;
    grid.innerHTML = '';
    (emojis[category] || []).forEach(emoji => {
        const span = document.createElement('span');
        span.textContent = emoji;
        span.onclick = () => insertEmoji(emoji);
        grid.appendChild(span);
    });
}

function insertEmoji(emoji) {
    const input = document.getElementById('chatInput');
    input.value += emoji;
    input.focus();
}

function toggleEmojiPicker() {
    const picker = document.getElementById('emojiPicker');
    picker.style.display = picker.style.display === 'none' ? 'block' : 'none';
}

// =========================================
// File/Image Handling
// =========================================
function handleImageSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire('Error', 'Ukuran gambar maksimal 5MB', 'error');
            return;
        }
        currentAttachment = file;
        showAttachmentPreview(file, true);
    }
}

function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 10 * 1024 * 1024) {
            Swal.fire('Error', 'Ukuran file maksimal 10MB', 'error');
            return;
        }
        currentAttachment = file;
        showAttachmentPreview(file, false);
    }
}

function showAttachmentPreview(file, isImage) {
    const preview = document.getElementById('attachmentPreview');
    const img = document.getElementById('attachmentImg');
    const name = document.getElementById('attachmentName');

    if (isImage) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; };
        reader.readAsDataURL(file);
        img.style.display = 'block';
    } else {
        img.style.display = 'none';
    }

    name.textContent = file.name;
    preview.style.display = 'flex';
}

function removeAttachment() {
    currentAttachment = null;
    document.getElementById('attachmentPreview').style.display = 'none';
    document.getElementById('attachmentImg').src = '';
    document.getElementById('attachmentName').textContent = '';
    // Reset file inputs
    document.getElementById('fileInput').value = '';
    document.getElementById('cameraInput').value = '';
    document.getElementById('imageInput').value = '';
}

// =========================================
// Text-to-Speech
// =========================================
function speakText(text) {
    if ('speechSynthesis' in window) {
        speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.rate = 0.9;
        utterance.pitch = 1.1;

        const voices = speechSynthesis.getVoices();
        const indonesianVoice = voices.find(v => v.lang.includes('id'));
        if (indonesianVoice) {
            utterance.voice = indonesianVoice;
        }

        speechSynthesis.speak(utterance);
    } else {
        Swal.fire('Info', 'Browser Anda tidak mendukung Text-to-Speech', 'info');
    }
}

// Sound toggle
const soundToggleBtn = document.getElementById('soundToggle');
if (soundToggleBtn) {
    soundToggleBtn.addEventListener('click', function () {
        soundEnabled = !soundEnabled;
        this.querySelector('i').className = soundEnabled ? 'fas fa-volume-up' : 'fas fa-volume-mute';
        if (!soundEnabled) speechSynthesis.cancel();
    });
}

// =========================================
// Referral
// =========================================
async function loadReferralStats() {
    try {
        const response = await fetch('../api/referral.php?action=stats');
        const data = await response.json();
        if (data.success) {
            document.getElementById('refTotalReferral').textContent = data.stats.total_referral;
            document.getElementById('refTotalKomisi').textContent = formatRupiah(data.stats.total_komisi);
            document.getElementById('refSaldo').textContent = formatRupiah(data.stats.saldo_komisi);
        }
    } catch (error) {
        console.error('Error loading referral stats:', error);
    }
}

async function loadReferrals() {
    const startDate = document.getElementById('refStartDate').value;
    const endDate = document.getElementById('refEndDate').value;

    let url = '../api/referral.php?action=list';
    if (startDate) url += '&start_date=' + startDate;
    if (endDate) url += '&end_date=' + endDate;

    try {
        const response = await fetch(url);
        const data = await response.json();

        const tbody = document.getElementById('referralTableBody');
        tbody.innerHTML = '';

        if (data.success && data.referrals.length > 0) {
            data.referrals.forEach(ref => {
                const statusBadge = ref.status === 'paid' ? 'badge-success' :
                    ref.status === 'pending' ? 'badge-warning' : 'badge-danger';
                tbody.innerHTML += `
                    <tr>
                        <td>${escapeHtml(ref.nama)}</td>
                        <td>${escapeHtml(ref.email)}</td>
                        <td>${formatDate(ref.tgl_gabung)}</td>
                        <td><span class="badge ${ref.user_status === 'active' ? 'badge-success' : 'badge-danger'}">${ref.user_status}</span></td>
                        <td>${ucfirst(ref.paket || 'free')}</td>
                        <td>${formatRupiah(ref.komisi)}</td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Belum ada referral</td></tr>';
        }

        // Init DataTable
        if (referralDT) referralDT.destroy();
        if (data.referrals && data.referrals.length > 0) {
            referralDT = $('#referralTable').DataTable({
                pageLength: 10,
                language: { search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data' }
            });
        }
    } catch (error) {
        console.error('Error loading referrals:', error);
    }
}

// =========================================
// Chat History
// =========================================
async function loadChatHistory() {
    try {
        const response = await fetch('../api/chat_history.php?action=list');
        const data = await response.json();

        const tbody = document.getElementById('historyTableBody');
        tbody.innerHTML = '';

        if (data.success && data.history.length > 0) {
            data.history.forEach(chat => {
                tbody.innerHTML += `
                    <tr>
                        <td>${formatDate(chat.tgl)}</td>
                        <td>${escapeHtml(chat.pertanyaan.substring(0, 80))}${chat.pertanyaan.length > 80 ? '...' : ''}</td>
                        <td>${escapeHtml(chat.jawaban_ringkas)}...</td>
                        <td>
                            <button onclick="viewChatDetail(${chat.id})" class="btn-sm" style="font-size:12px;">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--text-muted)">Belum ada riwayat chat</td></tr>';
        }

        if (chatHistoryDT) chatHistoryDT.destroy();
        if (data.history && data.history.length > 0) {
            chatHistoryDT = $('#historyTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                language: { search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data' }
            });
        }
    } catch (error) {
        console.error('Error loading chat history:', error);
    }
}

async function viewChatDetail(chatId) {
    try {
        const response = await fetch('../api/chat_history.php?action=detail&id=' + chatId);
        const data = await response.json();

        if (data.success) {
            const body = document.getElementById('chatDetailBody');
            body.innerHTML = `
                <div style="margin-bottom:15px;">
                    <strong style="color:var(--accent)">Pertanyaan:</strong>
                    <p style="margin-top:5px;line-height:1.8;">${escapeHtml(data.chat.pertanyaan)}</p>
                </div>
                <div>
                    <strong style="color:var(--accent)">Jawaban:</strong>
                    <div style="margin-top:5px;line-height:1.8;">${formatAIResponse(data.chat.jawaban)}</div>
                </div>
                <div style="margin-top:15px;font-size:12px;color:var(--text-muted);">
                    ${formatDate(data.chat.tgl)} | Model: ${data.chat.model_used} | Token: ${data.chat.token_used}
                </div>
            `;
            openModal('chatDetailModal');
        }
    } catch (error) {
        Swal.fire('Error', 'Gagal memuat detail chat', 'error');
    }
}

// =========================================
// Transactions
// =========================================
async function loadTransactions() {
    try {
        const response = await fetch('../api/transaction.php?action=history');
        const data = await response.json();

        const tbody = document.getElementById('transactionTableBody');
        tbody.innerHTML = '';

        if (data.success && data.transactions.length > 0) {
            data.transactions.forEach(tx => {
                const statusBadge = tx.status === 'paid' ? 'badge-success' :
                    tx.status === 'pending' ? 'badge-warning' :
                    tx.status === 'failed' ? 'badge-danger' : 'badge-info';

                let actionBtn = '';
                if (tx.status === 'pending' && !tx.bukti_bayar) {
                    actionBtn = `<button onclick="showUploadBukti(${tx.id}, '${tx.paket}', ${tx.harga})" class="btn-sm" style="font-size:12px;">
                        <i class="fas fa-upload"></i> Upload Bukti
                    </button>`;
                }

                tbody.innerHTML += `
                    <tr>
                        <td>${formatDate(tx.tgl_transaksi)}</td>
                        <td>${ucfirst(tx.paket)}</td>
                        <td>${formatRupiah(tx.harga)}</td>
                        <td>${ucfirst(tx.metode_pembayaran)}</td>
                        <td><span class="badge ${statusBadge}">${ucfirst(tx.status)}</span></td>
                        <td>${actionBtn}</td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Belum ada transaksi</td></tr>';
        }

        if (transactionDT) transactionDT.destroy();
        if (data.transactions && data.transactions.length > 0) {
            transactionDT = $('#transactionTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                language: { search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data' }
            });
        }
    } catch (error) {
        console.error('Error loading transactions:', error);
    }
}

async function buyPackage(paket) {
    const result = await Swal.fire({
        title: 'Beli Paket ' + ucfirst(paket) + '?',
        text: 'Anda akan membuat pesanan untuk paket ' + ucfirst(paket),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Beli!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#D4AF37'
    });

    if (!result.isConfirmed) return;

    try {
        const formData = new FormData();
        formData.append('action', 'create');
        formData.append('paket', paket);

        const response = await fetch('../api/transaction.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            const tx = data.transaction;
            showUploadBukti(tx.id, tx.paket, tx.harga);

            Swal.fire({
                title: 'Transaksi Dibuat!',
                html: `
                    <p>Silakan transfer ke:</p>
                    <p><strong>${tx.bank_name}</strong></p>
                    <p><strong>${tx.bank_account}</strong></p>
                    <p>a/n <strong>${tx.bank_holder}</strong></p>
                    <p>Jumlah: <strong>${formatRupiah(tx.harga)}</strong></p>
                    <p style="color:#FF4444;font-size:13px;">Batas waktu: ${formatDateTime(tx.batas_waktu)}</p>
                `,
                icon: 'info',
                confirmButtonColor: '#D4AF37'
            });

            loadTransactions();
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    } catch (error) {
        Swal.fire('Error', 'Terjadi kesalahan', 'error');
    }
}

async function buyWithKomisi(paket) {
    const result = await Swal.fire({
        title: 'Bayar dengan Komisi?',
        text: 'Saldo komisi Anda akan dikurangi untuk membeli paket ' + ucfirst(paket),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Bayar!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#D4AF37'
    });

    if (!result.isConfirmed) return;

    try {
        const formData = new FormData();
        formData.append('action', 'buy_with_komisi');
        formData.append('paket', paket);

        const response = await fetch('../api/transaction.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            Swal.fire('Berhasil!', data.message, 'success').then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    } catch (error) {
        Swal.fire('Error', 'Terjadi kesalahan', 'error');
    }
}

function showUploadBukti(txId, paket, harga) {
    document.getElementById('uploadTxId').value = txId;
    document.getElementById('invoiceInfo').innerHTML = `
        <p><strong>Invoice #${txId}</strong></p>
        <p>Paket: ${ucfirst(paket)}</p>
        <p>Total: ${formatRupiah(harga)}</p>
        <hr style="border-color:var(--card-border);margin:10px 0;">
        <p>Transfer ke:</p>
        <p><strong>Bank Mandiri</strong></p>
        <p><strong>1234567890</strong></p>
        <p>a/n Edubook AI Indonesia</p>
    `;
    openModal('uploadBuktiModal');
}

function initUploadBukti() {
    const form = document.getElementById('uploadBuktiForm');
    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const txId = document.getElementById('uploadTxId').value;
            const fileInput = document.getElementById('buktiFile');

            if (!fileInput.files[0]) {
                Swal.fire('Error', 'Pilih file bukti pembayaran', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'upload_proof');
            formData.append('transaction_id', txId);
            formData.append('bukti_bayar', fileInput.files[0]);

            try {
                const response = await fetch('../api/transaction.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire('Berhasil!', data.message, 'success');
                    closeModal('uploadBuktiModal');
                    loadTransactions();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            } catch (error) {
                Swal.fire('Error', 'Terjadi kesalahan', 'error');
            }
        });
    }
}

// =========================================
// Profile
// =========================================
function initEditProfile() {
    const form = document.getElementById('editProfileForm');
    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'update_profile');

            try {
                const response = await fetch('../api/auth.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire('Berhasil!', data.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            } catch (error) {
                Swal.fire('Error', 'Terjadi kesalahan', 'error');
            }
        });
    }
}

async function uploadProfilePhoto(input) {
    if (!input.files[0]) return;

    const formData = new FormData();
    formData.append('foto_profil', input.files[0]);

    try {
        const response = await fetch('../api/upload_profile.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            Swal.fire('Berhasil!', data.message, 'success').then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    } catch (error) {
        Swal.fire('Error', 'Terjadi kesalahan', 'error');
    }
}

// =========================================
// Modal
// =========================================
function openModal(id) {
    document.getElementById(id).classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}

// =========================================
// Utility Functions
// =========================================
function copyReferralCode() {
    const code = document.getElementById('referralCode') ?
        document.getElementById('referralCode').textContent : USER.referral_code;

    navigator.clipboard.writeText(code).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil disalin!',
            text: 'Kode referral: ' + code,
            timer: 1500,
            showConfirmButton: false
        });
    }).catch(() => {
        // Fallback
        const textArea = document.createElement('textarea');
        textArea.value = code;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        Swal.fire({ icon: 'success', title: 'Disalin!', timer: 1000, showConfirmButton: false });
    });
}

function copyText(text) {
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire({ icon: 'success', title: 'Teks disalin!', timer: 1000, showConfirmButton: false });
    });
}

function formatRupiah(amount) {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatDateTime(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' +
        d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}

function ucfirst(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}
