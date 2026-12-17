
// Mengambil elemen HTML
const loginForm = document.getElementById("loginForm");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const togglePassword = document.getElementById("togglePassword");
const message = document.getElementById("message");

// SHOW / HIDE PASSWORD
togglePassword.addEventListener("click", function () {

    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        togglePassword.textContent = "Sembunyikan";
    } else {
        passwordInput.type = "password";
        togglePassword.textContent = "Lihat";
    }

});

// LOGIN VALIDATION
loginForm.addEventListener("submit", function (event) {

    // Mencegah halaman reload
    event.preventDefault();

    const email = emailInput.value.trim();
    const password = passwordInput.value;

    // Reset pesan
    message.textContent = "";
    message.className = "message";

    // Validasi input
    if (email === "" || password === "") {
        showMessage("Email dan password wajib diisi!", "error");
        return;
    }

    if (password.length < 6) {
        showMessage("Password minimal 6 karakter!", "error");
        return;
    }

    // DEMO LOGIN
    // Akun ini hanya untuk simulasi frontend.
    if (
        email === "admin@arusumkm.com" &&
        password === "arus123"
    ) {
        showMessage("Login berhasil! Selamat datang di ARUS UMKM.", "success");

        console.log("User berhasil login:", email);

        // Untuk pengembangan selanjutnya,
        // arahkan ke halaman dashboard setelah backend tersedia.

    } else {
        showMessage("Email atau password tidak sesuai!", "error");
    }

});

// FUNCTION NOTIFIKASI
function showMessage(text, type) {
    message.textContent = text;
    message.className = "message " + type;
}

// LUPA PASSWORD
document.getElementById("forgotPassword")
    .addEventListener("click", function (event) {

        event.preventDefault();

        alert("Silakan hubungi administrator untuk reset password.");

    });

// DAFTAR AKUN
document.getElementById("registerLink")
    .addEventListener("click", function (event) {

        event.preventDefault();

        alert("Fitur pendaftaran akun akan segera tersedia!");

    });
