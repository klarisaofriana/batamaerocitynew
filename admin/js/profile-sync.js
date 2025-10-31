// admin/js/profile-sync.js
// Auto sync profile photo across all pages

function syncProfilePhoto() {
  console.log("Syncing profile photo...");

  fetch("includes/sync_profile.php")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        // Update session foto
        if (data.foto) {
          // Update avatar di header semua halaman
          updateHeaderAvatar(data.foto);

          console.log("Profile photo synced:", data.foto);
        } else {
          console.log("No profile photo found");
        }
      } else {
        console.log("Sync failed:", data.message);
      }
    })
    .catch((error) => {
      console.log("Sync error:", error);
    });
}

function updateHeaderAvatar(fotoPath) {
  const avatarImgs = document.querySelectorAll(".user-avatar img");
  const avatarIcons = document.querySelectorAll(".user-avatar i");

  if (avatarImgs.length > 0 && fotoPath) {
    // Bersihkan path
    let cleanPath = fotoPath.replace("profile:", "profiles");
    cleanPath = cleanPath.replace("//", "/");

    avatarImgs.forEach((avatarImg) => {
      avatarImg.src = "../" + cleanPath + "?v=" + Date.now();
      avatarImg.style.display = "block";
      avatarImg.alt = "Profile Photo";
    });

    // Sembunyikan icon jika gambar ada
    avatarIcons.forEach((avatarIcon) => {
      avatarIcon.style.display = "none";
    });
  } else if (avatarIcons.length > 0) {
    // Jika tidak ada foto, tampilkan icon
    avatarIcons.forEach((avatarIcon) => {
      avatarIcon.style.display = "flex";
    });

    avatarImgs.forEach((avatarImg) => {
      avatarImg.style.display = "none";
    });
  }
}

// Sync setiap 30 detik
setInterval(syncProfilePhoto, 30000);

// Sync saat page load
document.addEventListener("DOMContentLoaded", function () {
  setTimeout(syncProfilePhoto, 2000);
});

// Sync ketika kembali ke tab/window
document.addEventListener("visibilitychange", function () {
  if (!document.hidden) {
    setTimeout(syncProfilePhoto, 1000);
  }
});
