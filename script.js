/*
File: script.js
Tujuan: Membuat menu dropdown di sidebar bisa diklik
*/

// Menjalankan kode setelah semua HTML selesai dimuat
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Ambil semua tombol dropdown
    const dropbtns = document.querySelectorAll('.sidebar .dropbtn');

    // 2. Loop setiap tombol
    dropbtns.forEach(function(btn) {
        
        // 3. Tambahkan "pendengar klik"
        btn.addEventListener('click', function(e) {
            e.preventDefault(); // Mencegah link '#' pindah halaman
            
            // Ambil elemen <li> (parent) dan <div> (konten)
            const dropdown = this.parentElement; // Ini adalah <li>
            const content = dropdown.querySelector('.dropdown-content');
            
            // Cek apakah menu ini SUDAH aktif/terbuka
            const isActive = dropdown.classList.contains('active');

            // --- Logika Penting ---
            // A. Tutup semua dropdown LAIN
            document.querySelectorAll('.sidebar .dropdown').forEach(function(otherDropdown) {
                if (otherDropdown !== dropdown) { // Jika itu bukan menu yg diklik
                    otherDropdown.classList.remove('active');
                    otherDropdown.querySelector('.dropdown-content').style.display = 'none';
                }
            });

            // B. Buka/tutup dropdown YANG DIKLIK
            if (isActive) {
                // Jika sudah aktif, tutup
                dropdown.classList.remove('active');
                content.style.display = 'none';
            } else {
                // Jika belum aktif, buka
                dropdown.classList.add('active');
                content.style.display = 'block';
            }
        });
    });
});