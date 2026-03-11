<?php
require_once __DIR__ . '/confiq.php';
if (isLoggedIn()) {
    header('Location: user/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Edubook AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <a href="index.html" class="logo">
                <i class="fas fa-book-open"></i>
                <span>Edubook <span class="gold">AI</span></span>
            </a>
            <p>Buat akun baru dan dapatkan 50 pertanyaan gratis!</p>
        </div>

        <div class="auth-card">
            <h2>Daftar Gratis</h2>
            <div class="error-message" id="errorMessage"></div>

            <form id="registerForm">
                <div class="form-group">
                    <label>Nama Lengkap <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Nomor WhatsApp <small>(opsional)</small></label>
                    <div class="input-wrapper">
                        <i class="fab fa-whatsapp"></i>
                        <input type="tel" name="no_wa" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                        <button type="button" class="password-toggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Konfirmasi Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                        <button type="button" class="password-toggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Kelas <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-graduation-cap"></i>
                        <select name="kelas" class="form-control" required>
                            <option value="">Pilih Kelas</option>
                            <option value="1">Kelas 1 SD</option>
                            <option value="2">Kelas 2 SD</option>
                            <option value="3">Kelas 3 SD</option>
                            <option value="4">Kelas 4 SD</option>
                            <option value="5">Kelas 5 SD</option>
                            <option value="6">Kelas 6 SD</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Kode Referral <small>(opsional)</small></label>
                    <div class="input-wrapper">
                        <i class="fas fa-gift"></i>
                        <input type="text" name="referral_code" class="form-control" placeholder="Masukkan kode referral">
                    </div>
                </div>

                <button type="submit" class="btn-auth">
                    <span class="btn-text"><i class="fas fa-user-plus"></i> Daftar Sekarang</span>
                    <span class="spinner"></span>
                </button>
            </form>

            <div class="auth-footer">
                Sudah punya akun? <a href="login.php">Login</a>
            </div>
        </div>
    </div>

    <script src="assets/js/auth.js"></script>
</body>
</html>
