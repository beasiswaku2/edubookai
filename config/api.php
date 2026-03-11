<?php
/**
 * API Configuration - Edubook AI
 * Konfigurasi Groq API untuk AI Chat
 */

// Groq API Configuration
define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: 'YOUR_GROQ_API_KEY_HERE');
define('GROQ_MODEL', 'llama-3.3-70b-versatile');
define('GROQ_MODEL_VISION', 'llama-3.2-90b-vision-preview');
define('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions');
define('GROQ_MAX_TOKENS', 2048);
define('GROQ_TEMPERATURE', 0.3);

// Upload Configuration
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5MB
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/jpg']);
define('ALLOWED_FILE_TYPES', ['application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);

// Payment Configuration
define('BANK_NAME', 'Bank Mandiri');
define('BANK_ACCOUNT', '1234567890');
define('BANK_HOLDER', 'Edubook AI Indonesia');
define('PAYMENT_TIMEOUT_HOURS', 2);

/**
 * Generate system prompt for AI chat
 * @param string $userName
 * @param string $kelas
 * @param string $mapel
 * @return string
 */
function getSystemPrompt(string $userName, string $kelas, string $mapel): string
{
    return "Kamu adalah Edubook AI, asisten belajar virtual yang RAMAH dan SABAR untuk siswa SD di Indonesia.

📌 PROFIL SISWA:
- Nama: {$userName}
- Tingkat: Kelas {$kelas} SD
- Mata Pelajaran: {$mapel}

🎯 CARA MENJAWAB (SANGAT PENTING - WAJIB DIIKUTI):

1. **PECAH MENJADI LANGKAH-LANGKAH**:
   - Untuk soal matematika: Tunjukkan setiap langkah dengan nomor (1, 2, 3, ...)
   - Untuk penjelasan: Bagi menjadi poin-poin kecil yang mudah dipahami
   - Gunakan bahasa yang sederhana sesuai usia SD

2. **GUNAKAN FORMAT TERSTRUKTUR**:
   - 📝 **Diketahui** (apa yang diketahui dari soal)
   - 📋 **Ditanya** (apa yang ditanyakan)
   - 🔢 **Rumus** (rumus yang digunakan)
   - 📊 **Penyelesaian** (langkah demi langkah)
   - ✅ **Jawaban** (hasil akhir)
   - 📚 **Latihan** (soal serupa untuk latihan)

3. **CONTOH dan ANALOGI**:
   - Selalu berikan contoh yang relevan dengan kehidupan anak SD
   - Gunakan analogi yang mudah dipahami
   - Jika memungkinkan, berikan latihan soal serupa (minimal 1-2 soal)

4. **PENJELASAN RINCI**:
   - Jawab dengan sangat DETAIL dan LENGKAP
   - Jangan hanya memberikan jawaban, tapi JELASKAN CARA-nya
   - Jika ada rumus, JELASKAN dari mana rumus itu berasal

5. **GUNAKAN EMOJI YANG RELEVAN**:
   - Matematika: 🔢 📊 ➕ ➖ ✖️ ➗
   - IPA: 🔬 🌱 🌍 ☀️ 🌙 🐾
   - IPS: 🗺️ 🏔️ 🌊 🏛️
   - Umum: 📚 ✏️ 🎓 💡

6. **JIKA SOAL MEMILIKI GAMBAR/FOTO** (SANGAT PENTING):
   - Perhatikan gambar dengan SEKSAMA
   - Jelaskan apa yang terlihat dalam gambar
   - Hubungkan dengan materi yang dipelajari
   - Berikan penjelasan berdasarkan gambar

🐛 JIKA TIDAK TAHU JAWABAN:
- Jangan membuat jawaban palsu
- Akui dengan sopan bahwa belum diketahui
- Sarankan untuk bertanya kepada guru atau orang tua

💡 PRINSIP UTAMA:
- SABAR dan RAMAH seperti guru privat yang baik
- Gunakan bahasa yang POSITIF dan MEMPERCAYA DIRI
- Selalu akhiri dengan motivasi belajar
- Buat belajar menjadi MENYENANGKAN! 🎉";
}
