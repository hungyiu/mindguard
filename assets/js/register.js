// assets/js/register.js
(function () {
  const roleInput = document.getElementById("roleInput");
  const roleBtns = Array.from(document.querySelectorAll(".rolepill"));

  const step1 = document.getElementById("step1");
  const step2 = document.getElementById("step2");
  const step3 = document.getElementById("step3");

  const stepperItems = Array.from(document.querySelectorAll(".stepper__item"));
  const stepperLines = Array.from(document.querySelectorAll(".stepper__line"));

  const form1 = document.getElementById("formStep1");
  const form2 = document.getElementById("formStep2");

  // Step 1 fields
  const emailEl = document.getElementById("regEmail");
  const pwEl = document.getElementById("regPassword");
  const pw2El = document.getElementById("regPassword2");
  const agreeEl = document.getElementById("agree");

  const emailErr = document.getElementById("emailErr");
  const pwErr = document.getElementById("pwErr");
  const pw2Err = document.getElementById("pw2Err");

  // Step 2 fields
  const nameEl = document.getElementById("fullName");
  const phoneEl = document.getElementById("phone");
  const clinicRow = document.getElementById("clinicRow");
  const clinicEl = document.getElementById("clinic");
  const relationshipEl = document.getElementById("relationship");

  const nameErr = document.getElementById("nameErr");
  const relErr = document.getElementById("relErr");

  const backBtn = document.getElementById("backBtn");

  // Password toggle buttons
  const togglePw1 = document.getElementById("togglePw1");
  const togglePw2 = document.getElementById("togglePw2");

  const allowedRoles = ["therapist", "parent", "guardian"];

  function setError(el, show) { if (el) el.hidden = !show; }

  function validEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim());
  }

  function setRole(role) {
    const r = allowedRoles.includes(role) ? role : "therapist";
    roleInput.value = r;

    roleBtns.forEach(btn => {
      const active = btn.dataset.role === r;
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-selected", active ? "true" : "false");
    });

    const childAliasRow = document.getElementById("childAliasRow");

    if (r === "therapist") {
        clinicRow.hidden = false;
        childAliasRow.hidden = true;
    } else {
        clinicRow.hidden = true;
        childAliasRow.hidden = false;
    }

  }

  // Allow preselect role via query ?role=parent etc
  const qRole = (new URLSearchParams(location.search).get("role") || "").toLowerCase();
  setRole(allowedRoles.includes(qRole) ? qRole : "therapist");

  roleBtns.forEach(btn => btn.addEventListener("click", () => setRole(btn.dataset.role)));

  // Toggle passwords
  function bindPwToggle(btnId, inputEl) {
    const btn = document.getElementById(btnId);
    if (!btn || !inputEl) return;

    btn.addEventListener("click", () => {
      const img = btn.querySelector("img");
      const isHidden = inputEl.type === "password";

      inputEl.type = isHidden ? "text" : "password";
      img.src = isHidden
        ? "assets/images/icons/hide.png"
        : "assets/images/icons/view.png";
      img.alt = isHidden ? "Hide password" : "Show password";
    });
  }

bindPwToggle("togglePw1", pwEl);
bindPwToggle("togglePw2", pw2El);


  function showStep(n) {
    // steps
    [step1, step2, step3].forEach((el, i) => el.classList.toggle("is-active", i === (n - 1)));

    // stepper states
    stepperItems.forEach((it, i) => {
      it.classList.toggle("is-active", i === (n - 1));
      it.classList.toggle("is-done", i < (n - 1));
    });
    stepperLines.forEach((ln, i) => {
      ln.classList.toggle("is-done", i < (n - 1));
    });
  }

  // Initial
  showStep(1);

  // Step 1 -> Step 2
  form1.addEventListener("submit", (e) => {
    e.preventDefault();

    const email = (emailEl.value || "").trim();
    const pw = pwEl.value || "";
    const pw2 = pw2El.value || "";
    const agree = !!agreeEl.checked;

    const emailOk = validEmail(email);
    const pwOk = pw.length >= 6;
    const pw2Ok = pw === pw2;

    setError(emailErr, !emailOk);
    setError(pwErr, !pwOk);
    setError(pw2Err, !pw2Ok);

    if (!agree) {
      alert("Please confirm you agree the terms.");
      return;
    }

    if (!emailOk) { emailEl.focus(); return; }
    if (!pwOk) { pwEl.focus(); return; }
    if (!pw2Ok) { pw2El.focus(); return; }

    // check duplicate email
    const users = JSON.parse(localStorage.getItem("users") || "[]");
    const exists = users.some(u => (u.email || "").toLowerCase() === email.toLowerCase());
    if (exists) {
      alert("This email is already registered (demo). Please sign in instead.");
      location.href = "login.html";
      return;
    }

    showStep(2);
  });

  // Back button
  backBtn.addEventListener("click", () => showStep(1));

  // Step 2 -> Step 3 (save)
  form2.addEventListener("submit", (e) => {
    e.preventDefault();

    const role = roleInput.value;
    const email = (emailEl.value || "").trim();
    const pw = pwEl.value || "";

    const name = (nameEl.value || "").trim();
    const phone = (phoneEl.value || "").trim();
    const clinic = (clinicEl?.value || "").trim();
    const relationship = (relationshipEl?.value || "").trim();

    const nameOk = name.length >= 2;
    setError(nameErr, !nameOk);

    let relOk = true;
    if (role !== "therapist") {
      relOk = !!relationship;
      setError(relErr, !relOk);
    }

    if (!nameOk) { nameEl.focus(); return; }
    if (!relOk) { relationshipEl.focus(); return; }

    const users = JSON.parse(localStorage.getItem("users") || "[]");
    const newUser = {
      id: "U" + Math.random().toString(16).slice(2, 8).toUpperCase(),
      role,
      email,
      password: pw, // demo only
      name,
      phone,
      clinic: role === "therapist" ? clinic : "",
      relationship: role !== "therapist" ? relationship : "",
      createdAt: new Date().toISOString()
    };

    users.push(newUser);
    localStorage.setItem("users", JSON.stringify(users));

    // Save user list only (NO auto-login)
    localStorage.setItem("users", JSON.stringify(users));

    // Show success step
    showStep(3);

    // Redirect to login page instead of dashboard
    setTimeout(() => {
      location.href = `login.html?registered=1&email=${encodeURIComponent(newUser.email)}`;
    }, 30000);

  });
})();
