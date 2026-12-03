const darkModeBtn = document.getElementById("darkModeBtn");

function updateDarkModeButton() {
    if (document.body.classList.contains("dark-mode")) {
        darkModeBtn.innerHTML = "☀️ <span>Light Mode</span>";
    } else {
        darkModeBtn.innerHTML = "🌙 <span>Dark Mode</span>";
    }
}

// Cek pilihan sebelumnya
if (localStorage.getItem("darkMode") === "true") {
    document.body.classList.add("dark-mode");
}

updateDarkModeButton();

// Tombol Dark Mode
darkModeBtn.addEventListener("click", function () {

    document.body.classList.toggle("dark-mode");

    const isDark = document.body.classList.contains("dark-mode");

    localStorage.setItem("darkMode", isDark);

    updateDarkModeButton();
});