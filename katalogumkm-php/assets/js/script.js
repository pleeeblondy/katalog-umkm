/* ============================================================
   KatalogUMKM - script.js
   JavaScript sederhana untuk interaksi ringan
   (semua proses data tetap lewat form POST ke PHP)
   ============================================================ */

document.addEventListener("DOMContentLoaded", function () {

    /* 1. Konfirmasi sebelum menghapus data
       Cara pakai: <form class="form-hapus" ...> */
    var formHapus = document.querySelectorAll(".form-hapus");
    formHapus.forEach(function (form) {
        form.addEventListener("submit", function (e) {
            var yakin = confirm("Yakin ingin menghapus data ini? Data yang dihapus tidak bisa dikembalikan.");
            if (!yakin) e.preventDefault();
        });
    });

    /* 2. Preview foto produk sebelum di-upload
       Cara pakai: <input type="file" id="input-foto"> dan <img id="preview-foto"> */
    var inputFoto = document.getElementById("input-foto");
    if (inputFoto) {
        inputFoto.addEventListener("change", function () {
            var file = this.files[0];
            if (!file) return;

            // Batasi ukuran 5 MB
            if (file.size > 5 * 1024 * 1024) {
                alert("Ukuran foto maksimal 5 MB!");
                this.value = "";
                return;
            }

            var preview = document.getElementById("preview-foto");
            if (preview) {
                var reader = new FileReader();
                reader.onload = function (e) { preview.src = e.target.result; };
                reader.readAsDataURL(file);
            }
        });
    }

    /* 3. Tampilkan / sembunyikan password di halaman login */
    var togglePassword = document.getElementById("toggle-password");
    if (togglePassword) {
        togglePassword.addEventListener("change", function () {
            var inputPassword = document.getElementById("password");
            inputPassword.type = this.checked ? "text" : "password";
        });
    }

    /* 4. Notifikasi (flash message) hilang sendiri setelah 4 detik */
    var notif = document.querySelector(".notif");
    if (notif) {
        setTimeout(function () {
            notif.style.transition = "opacity .5s";
            notif.style.opacity = "0";
            setTimeout(function () { notif.remove(); }, 500);
        }, 4000);
    }

    /* 5. Isi otomatis akun demo di halaman login
       Cara pakai: <button data-email="..." data-password="..."> */
    var tombolDemo = document.querySelectorAll(".akun-demo button[data-email]");
    tombolDemo.forEach(function (tombol) {
        tombol.addEventListener("click", function () {
            document.getElementById("email").value = this.dataset.email;
            document.getElementById("password").value = this.dataset.password;
        });
    });
});
