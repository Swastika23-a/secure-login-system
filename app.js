function showToast(message, type = "success") {
  const toast = document.getElementById("toast");
  if (!toast) return;

  toast.textContent = message;
  toast.className = `toast ${type} show`;

  setTimeout(() => {
    toast.classList.remove("show");
  }, 3000);
}

function setLoading(button, loading = true) {
  if (!button) return;

  const text = button.querySelector(".btn-text");
  const loader = button.querySelector(".loader");

  if (loading) {
    if (text) text.style.display = "none";
    if (loader) loader.style.display = "inline-block";
    button.disabled = true;
  } else {
    if (text) text.style.display = "inline";
    if (loader) loader.style.display = "none";
    button.disabled = false;
  }
}

function initPasswordToggles() {
  document.querySelectorAll(".password-toggle").forEach((btn) => {
    btn.addEventListener("click", () => {
      const inputId = btn.getAttribute("data-toggle-password");
      const input = document.getElementById(inputId);
      if (!input) return;

      if (input.type === "password") {
        input.type = "text";
        btn.textContent = "Hide";
      } else {
        input.type = "password";
        btn.textContent = "Show";
      }
    });
  });
}

function initThemeToggle() {
  const button = document.getElementById("themeToggle");
  if (!button) return;

  const savedTheme = localStorage.getItem("theme") || "dark";

  if (savedTheme === "light") {
    document.body.classList.add("light");
    button.textContent = "🌞";
  } else {
    document.body.classList.remove("light");
    button.textContent = "🌙";
  }

  button.addEventListener("click", () => {
    document.body.classList.toggle("light");
    const isLight = document.body.classList.contains("light");
    localStorage.setItem("theme", isLight ? "light" : "dark");
    button.textContent = isLight ? "🌞" : "🌙";
  });
}

function initPasswordStrength() {
  const passwordInput = document.getElementById("password");
  const fill = document.getElementById("strengthFill");
  const text = document.getElementById("strengthText");

  if (!passwordInput || !fill || !text) return;

  passwordInput.addEventListener("input", () => {
    const val = passwordInput.value;
    const hasLower = /[a-z]/.test(val);
    const hasUpper = /[A-Z]/.test(val);
    const hasNumber = /\d/.test(val);
    const hasSpecial = /[^A-Za-z0-9]/.test(val);

    const score = [hasLower, hasUpper, hasNumber, hasSpecial].filter(Boolean).length;

    fill.className = "";

    if (val.length < 6 || score <= 1) {
      fill.classList.add("weak");
      text.textContent = "Weak password";
    } else if (score <= 3) {
      fill.classList.add("medium");
      text.textContent = "Medium password";
    } else {
      fill.classList.add("strong");
      text.textContent = "Strong password";
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  initPasswordToggles();
  initThemeToggle();
  initPasswordStrength();
});