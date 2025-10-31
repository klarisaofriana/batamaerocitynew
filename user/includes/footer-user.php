        </div><!-- End Content Area -->
    </div><!-- End Main Content -->

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    /* Style untuk button dalam SweetAlert */
    .swal2-popup .swal2-actions {
        gap: 8px !important;
        margin: 0 !important;
    }

    .btn-logout-custom {
        background: linear-gradient(135deg, #1c5daa 0%, #144a8c 100%) !important;
        border: none !important;
        color: white !important;
        padding: 10px 24px !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        transition: all 0.3s ease !important;
        margin: 0 !important;
        font-size: 14px !important;
    }

    .btn-logout-custom:hover {
        background: linear-gradient(135deg, #144a8c 0%, #0d3a6b 100%) !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(28, 93, 170, 0.3) !important;
    }

    .btn-cancel-custom {
        background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%) !important;
        border: none !important;
        color: white !important;
        padding: 10px 24px !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        transition: all 0.3s ease !important;
        margin: 0 !important;
        font-size: 14px !important;
    }

    .btn-cancel-custom:hover {
        background: linear-gradient(135deg, #5a6268 0%, #495057 100%) !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3) !important;
    }
    </style>

    <script>
    // Fungsi untuk logout dengan konfirmasi - VERSI DIPERBAIKI
    function confirmLogout() {
        console.log('Logout function called'); // Debug
        
        Swal.fire({
            title: 'Yakin ingin keluar?',
            text: "Anda akan logout dari sistem user",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: 'transparent',
            cancelButtonColor: 'transparent',
            confirmButtonText: '<span class="btn-logout-custom">Ya, Logout</span>',
            cancelButtonText: '<span class="btn-cancel-custom">Batal</span>',
            reverseButtons: true,
            customClass: {
                confirmButton: 'btn-logout-custom',
                cancelButton: 'btn-cancel-custom'
            },
            buttonsStyling: false,
            showClass: {
                popup: 'animate__animated animate__fadeInDown'
            },
            hideClass: {
                popup: 'animate__animated animate__fadeOutUp'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Tampilkan loading
                Swal.fire({
                    title: 'Logging out...',
                    text: 'Sedang memproses logout',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Redirect setelah 1 detik
                setTimeout(() => {
                    window.location.href = '../logout.php';
                }, 1000);
            }
        });
    }

    // Alternatif sederhana dengan confirm browser
    function confirmLogoutSimple() {
        if (confirm('Yakin ingin keluar dari sistem?')) {
            window.location.href = '../logout.php';
        }
    }

    // Fungsi untuk upload avatar dari header
    function openHeaderAvatarUpload() {
        document.getElementById('headerAvatarUploadInput').click();
    }

    // Handle file selection dari header
    document.getElementById('headerAvatarUploadInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validasi file
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire({
                    icon: 'error',
                    title: 'File terlalu besar',
                    text: 'Ukuran file maksimal 2MB',
                    confirmButtonColor: '#1c5daa',
                });
                return;
            }
            
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Format tidak didukung',
                    text: 'Gunakan format JPG, JPEG, PNG, atau WEBP',
                    confirmButtonColor: '#1c5daa',
                });
                return;
            }
            
            // Preview gambar sebelum upload
            const reader = new FileReader();
            reader.onload = function(event) {
                // Tampilkan preview di header
                const avatarImage = document.getElementById('avatar-image');
                if (avatarImage) {
                    avatarImage.src = event.target.result;
                }
                
                // Konfirmasi upload
                Swal.fire({
                    title: 'Upload Foto Profil?',
                    text: 'Anda akan diarahkan ke halaman profil untuk menyelesaikan proses',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#1c5daa',
                    cancelButtonColor: '#6c757d',
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Submit form - akan diarahkan ke profile_user.php
                        document.getElementById('headerAvatarUploadForm').submit();
                        
                        // Tampilkan loading
                        Swal.fire({
                            title: 'Mengupload...',
                            text: 'Mengarahkan ke halaman profil',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    } else {
                        // Reset preview jika dibatalkan
                        if (avatarImage) {
                            const originalSrc = avatarImage.getAttribute('data-original-src') || avatarImage.src.split('?')[0];
                            avatarImage.src = originalSrc + '?reset=' + Date.now();
                        }
                        // Reset input file
                        e.target.value = '';
                    }
                });
            };
            reader.readAsDataURL(file);
        }
    });

    // Fungsi untuk menampilkan icon jika gambar error
    function showAvatarIcon() {
        const avatarImage = document.getElementById('avatar-image');
        const avatarIcon = document.getElementById('avatar-icon');
        
        if (avatarImage) {
            avatarImage.style.display = 'none';
            // Simpan original src untuk recovery
            avatarImage.setAttribute('data-original-src', avatarImage.src);
        }
        if (avatarIcon) avatarIcon.style.display = 'block';
    }

    // Auto refresh avatar ketika ada parameter di URL
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('avatar_updated') || urlParams.has('profile_updated')) {
            console.log('🔄 Avatar updated detected in header');
            
            // Refresh avatar image dengan cache busting
            const avatarImage = document.getElementById('avatar-image');
            if (avatarImage) {
                const newSrc = avatarImage.src.split('?')[0] + '?header_refresh=' + Date.now();
                avatarImage.src = newSrc;
                avatarImage.style.display = 'block';
            }
            
            // Sembunyikan icon jika gambar berhasil dimuat
            const avatarIcon = document.getElementById('avatar-icon');
            if (avatarIcon) {
                avatarIcon.style.display = 'none';
            }
            
            // Refresh username
            const usernameElement = document.getElementById('header-username');
            if (usernameElement) {
                // Ambil dari session storage atau refresh halaman
                const currentUsername = '<?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>';
                usernameElement.textContent = currentUsername;
            }
        }
    });

    // Global function untuk refresh avatar di semua halaman
    function refreshHeaderAvatar() {
        console.log('🔄 Refreshing header avatar globally...');
        
        const avatarImage = document.getElementById('avatar-image');
        if (avatarImage) {
            const newSrc = avatarImage.src.split('?')[0] + '?global_refresh=' + Date.now();
            avatarImage.src = newSrc;
        }
    }

    // Auto refresh periodik setiap 2 menit
    setInterval(refreshHeaderAvatar, 120000);
    </script>
</body>
</html>