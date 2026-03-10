// assets/js/login.js
(function () {
  const roleInput = document.getElementById("roleInput");
  const roleBtns  = Array.from(document.querySelectorAll(".rolepill"));
  const form      = document.getElementById("loginForm");
  const emailEl   = document.getElementById("email");
  const pwEl      = document.getElementById("password");
  const emailErr  = document.getElementById("emailErr");
  const pwErr     = document.getElementById("pwErr");
  const togglePw  = document.getElementById("togglePw");
  const remember  = document.getElementById("rememberMe");

  // ── 1. Show success banner if redirected from registration ───────────────
  const params = new URLSearchParams(location.search);
  if (params.get("registered") === "1") {
    const msg = document.getElementById("regSuccess");
    if (msg) msg.hidden = false;
    const regEmail = params.get("email");
    if (regEmail && emailEl) emailEl.value = regEmail;
  }

  // ── 2. Role pills ─────────────────────────────────────────────────────────
  const allowed = ["therapist", "parent", "guardian"];

  function setRole(role) {
    const r = allowed.includes(role) ? role : "therapist";
    if (roleInput) roleInput.value = r;
    roleBtns.forEach(btn => {
      const active = btn.dataset.role === r;
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-selected", active ? "true" : "false");
    });
  }

  const qRole = (params.get("role") || "").toLowerCase();
  setRole(allowed.includes(qRole) ? qRole : "therapist");

  roleBtns.forEach(btn =>
    btn.addEventListener("click", () => setRole(btn.dataset.role))
  );

  // ── 3. Password visibility toggle ─────────────────────────────────────────
  togglePw?.addEventListener("click", () => {
    const img     = togglePw.querySelector("img");
    const showing = pwEl.type === "text";
    pwEl.type = showing ? "password" : "text";
    if (img) {
      img.src = showing
        ? "assets/images/icons/view.png"
        : "assets/images/icons/hide.png";
      img.alt = showing ? "Show password" : "Hide password";
    }
  });

  // ── 4. Remember-me: prefill saved email on page load ──────────────────────
  const savedEmail = localStorage.getItem("mb_rememberEmail");
  if (savedEmail && emailEl) {
    emailEl.value = savedEmail;
    if (remember) remember.checked = true;
  }

  // ── 5. Client-side validation (let form submit to PHP if valid) ───────────
  function validEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim());
  }

  form?.addEventListener("submit", (e) => {
    const email = (emailEl?.value || "").trim();
    const pw    = pwEl?.value || "";

    const emailOk = validEmail(email);
    const pwOk    = pw.length >= 1; // PHP handles real validation

    if (emailErr) emailErr.hidden = emailOk;
    if (pwErr)    pwErr.hidden    = pwOk;

    if (!emailOk) { e.preventDefault(); emailEl?.focus(); return; }
    if (!pwOk)    { e.preventDefault(); pwEl?.focus();    return; }

    // Save or clear remembered email
    if (remember?.checked) {
      localStorage.setItem("mb_rememberEmail", email);
    } else {
      localStorage.removeItem("mb_rememberEmail");
    }

    // Form submits normally to PHP — no preventDefault here
  });
})();
