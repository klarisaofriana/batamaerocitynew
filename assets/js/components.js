// Fungsi untuk memuat navbar
function loadNavbar() {
  fetch("components/navbar.html")
    .then((response) => response.text())
    .then((data) => {
      document.getElementById("navbar-container").innerHTML = data;
      initializeNavbar();
    });
}

// Fungsi untuk memuat footer
function loadFooter() {
  fetch("components/footer.html")
    .then((response) => response.text())
    .then((data) => {
      document.getElementById("footer-container").innerHTML = data;
    });
}

// Fungsi untuk menginisialisasi navbar
function initializeNavbar() {
  // Navbar active link handling
  const navLinks = document.querySelectorAll(".custom-navbar .nav-link");
  const currentPath = window.location.pathname.split("/").pop() || "index.html";

  // Set active berdasarkan URL
  navLinks.forEach((link) => {
    const linkPath = link.getAttribute("href");
    if (linkPath === currentPath) {
      link.classList.add("active");
    }
  });

  // Tambahkan efek klik sementara
  navLinks.forEach((link) => {
    link.addEventListener("click", function () {
      navLinks.forEach((l) => l.classList.remove("active"));
      this.classList.add("active");
    });
  });
}

// Muat komponen saat halaman dimuat
document.addEventListener("DOMContentLoaded", function () {
  if (document.getElementById("navbar-container")) {
    loadNavbar();
  }

  if (document.getElementById("footer-container")) {
    loadFooter();
  }
});
