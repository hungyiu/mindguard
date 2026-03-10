(function () {
  "use strict";

  function safeParse(json) {
    try { return JSON.parse(json); } catch { return null; }
  }

  function setHidden(el, hidden) {
    if (el) el.hidden = !!hidden;
  }

  function roleLabel(r) {
    const x = String(r || "").toLowerCase();
    if (x === "therapist") return "Therapist";
    if (x === "parent") return "Parent";
    if (x === "guardian") return "Guardian";
    return "User";
  }

  // ----- Auth -----
  const currentUser = safeParse(localStorage.getItem("currentUser") || "null");
  if (!currentUser) {
    location.href = "login.html";
    return;
  }

  function loadUsers() {
    return safeParse(localStorage.getItem("users") || "[]") || [];
  }
  function saveUsers(users) {
    localStorage.setItem("users", JSON.stringify(users));
  }
  function findUserRecord(email) {
    const users = loadUsers();
    const idx = users.findIndex(u => (u.email || "").toLowerCase() === String(email || "").toLowerCase());
    return { users, idx, user: idx >= 0 ? users[idx] : null };
  }

  // Prefer full record from users[] if exists (contains password)
  const rec = findUserRecord(currentUser.email);
  const source = rec.user || currentUser;

  const profile = {
    role: source.role || currentUser.role,
    name: source.name || currentUser.name || roleLabel(currentUser.role),
    email: source.email || currentUser.email,
    phone: source.phone || "",
    bio: source.bio || source.clinic || source.relationship || "",
    location: source.location || ""
  };

  // ----- Tabs (left menu) -----
  const tabs = Array.from(document.querySelectorAll(".accttab[data-tab]"));
  const panelProfile = document.getElementById("panelProfile");
  const panelPrefs = document.getElementById("panelPrefs");
  const panelNotif = document.getElementById("panelNotif");

  function showPanel(which) {
    tabs.forEach(t => t.classList.toggle("is-active", t.dataset.tab === which));
    setHidden(panelProfile, which !== "profile");
    setHidden(panelPrefs, which !== "prefs");
    setHidden(panelNotif, which !== "notif");
  }

  tabs.forEach(t => t.addEventListener("click", () => showPanel(t.dataset.tab || "profile")));
  // default
  showPanel("profile");

  // logout
  const logoutBtn = document.getElementById("logoutBtn");
  logoutBtn?.addEventListener("click", () => {
    localStorage.removeItem("currentUser");
    location.href = "login.html";
  });

  // ----- Profile view elements -----
  const profNameText = document.getElementById("profNameText");
  const profRoleText = document.getElementById("profRoleText");
  const profLocationText = document.getElementById("profLocationText");

  const vFullName = document.getElementById("vFullName");
  const vRole = document.getElementById("vRole");
  const vEmail = document.getElementById("vEmail");
  const vPhone = document.getElementById("vPhone");
  const vBio = document.getElementById("vBio");

  const personalView = document.getElementById("personalView");
  const personalEdit = document.getElementById("personalEdit");

  // edit controls (two edit buttons, same behavior)
  const editPersonalBtn = document.getElementById("editPersonalBtn");
  const personalActions = document.getElementById("personalActions");
  const cancelPersonalBtn = document.getElementById("cancelPersonalBtn");
  const savePersonalBtn = document.getElementById("savePersonalBtn");

  const editPersonalBtn2 = document.getElementById("editPersonalBtn2");
  const personalActions2 = document.getElementById("personalActions2");
  const cancelPersonalBtn2 = document.getElementById("cancelPersonalBtn2");
  const savePersonalBtn2 = document.getElementById("savePersonalBtn2");

  // edit inputs
  const eFullName = document.getElementById("eFullName");
  const eRole = document.getElementById("eRole");
  const eEmail = document.getElementById("eEmail");
  const ePhone = document.getElementById("ePhone");
  const eBio = document.getElementById("eBio");
  const eLocation = document.getElementById("eLocation");

  function renderProfile() {
    if (profNameText) profNameText.textContent = profile.name || "—";
    if (profRoleText) profRoleText.textContent = roleLabel(profile.role);
    if (profLocationText) profLocationText.textContent = profile.location ? profile.location : "—";

    if (vFullName) vFullName.textContent = profile.name || "—";
    if (vRole) vRole.textContent = roleLabel(profile.role);
    if (vEmail) vEmail.textContent = profile.email || "—";
    if (vPhone) vPhone.textContent = profile.phone || "—";
    if (vBio) vBio.textContent = profile.bio || "—";

    if (eFullName) eFullName.value = profile.name || "";
    if (eRole) eRole.value = roleLabel(profile.role);
    if (eEmail) eEmail.value = profile.email || "";
    if (ePhone) ePhone.value = profile.phone || "";
    if (eBio) eBio.value = profile.bio || "";
    if (eLocation) eLocation.value = profile.location || "";
  }

  function setEditMode(on) {
    const view = document.getElementById("personalView");
    const edit = document.getElementById("personalEdit");

    const editBtnTop = document.getElementById("editPersonalBtn");
    const actionsTop = document.getElementById("personalActions");

    const editBtn = document.getElementById("editPersonalBtn2");
    const actions = document.getElementById("personalActions2");

    if (view) view.hidden = on;     // when editing, hide view
    if (edit) edit.hidden = !on;    // when editing, show edit

    if (editBtnTop) editBtnTop.hidden = on;
    if (actionsTop) actionsTop.hidden = !on;

    if (editBtn) editBtn.hidden = on;
    if (actions) actions.hidden = !on;
    }


  renderProfile();
  setEditMode(false);

  function startEdit() { setEditMode(true); }
  function cancelEdit() { renderProfile(); setEditMode(false); }

  editPersonalBtn?.addEventListener("click", startEdit);
  editPersonalBtn2?.addEventListener("click", startEdit);
  cancelPersonalBtn?.addEventListener("click", cancelEdit);
  cancelPersonalBtn2?.addEventListener("click", cancelEdit);

  function saveEdit() {
    const name = (eFullName?.value || "").trim();
    const email = (eEmail?.value || "").trim();
    const phone = (ePhone?.value || "").trim();
    const bio = (eBio?.value || "").trim();
    const location = (eLocation?.value || "").trim();

    if (name.length < 2) {
      alert("Please enter a valid name.");
      eFullName?.focus();
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      alert("Please enter a valid email address.");
      eEmail?.focus();
      return;
    }

    // update users[] record if exists
    const r = findUserRecord(currentUser.email);
    if (r.user) {
      const emailTaken = r.users.some((u, i) =>
        i !== r.idx && (u.email || "").toLowerCase() === email.toLowerCase()
      );
      if (emailTaken) {
        alert("That email is already registered (demo).");
        return;
      }

      r.users[r.idx] = { ...r.user, name, email, phone, bio, location };
      saveUsers(r.users);
    }

    // update currentUser used across UI
    const updatedCurrent = { ...currentUser, name, email, phone, bio, location };
    localStorage.setItem("currentUser", JSON.stringify(updatedCurrent));

    // update in-memory + rerender
    profile.name = name;
    profile.email = email;
    profile.phone = phone;
    profile.bio = bio;
    profile.location = location;

    renderProfile();
    setEditMode(false);
    alert("Profile updated (demo).");
  }

  savePersonalBtn?.addEventListener("click", saveEdit);
  savePersonalBtn2?.addEventListener("click", saveEdit);

  // ----- Password change -----
  const curPw = document.getElementById("curPw");
  const newPw = document.getElementById("newPw");
  const newPw2 = document.getElementById("newPw2");
  const curPwErr = document.getElementById("curPwErr");
  const newPwErr = document.getElementById("newPwErr");
  const newPw2Err = document.getElementById("newPw2Err");
  const savePwBtn = document.getElementById("savePwBtn");
  const pwOk = document.getElementById("pwOk");

  function bindPwToggle(btnId, inputId) {
    const btn = document.getElementById(btnId);
    const input = document.getElementById(inputId);
    if (!btn || !input) return;

    btn.addEventListener("click", () => {
      const img = btn.querySelector("img");
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      img.src = show ? "assets/images/icons/hide.png" : "assets/images/icons/view.png";
      img.alt = show ? "Hide password" : "Show password";
      btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
    });
  }
  bindPwToggle("toggleCurPw", "curPw");
  bindPwToggle("toggleNewPw", "newPw");
  bindPwToggle("toggleNewPw2", "newPw2");

  function clearPwErrors() {
    setHidden(curPwErr, true);
    setHidden(newPwErr, true);
    setHidden(newPw2Err, true);
    setHidden(pwOk, true);
  }

  savePwBtn?.addEventListener("click", () => {
    clearPwErrors();

    const cur = curPw?.value || "";
    const n1 = newPw?.value || "";
    const n2 = newPw2?.value || "";

    const r = findUserRecord(profile.email);
    if (!r.user) {
      alert("This account is not found in the demo user list. Please register first (demo).");
      return;
    }

    const curOk = (r.user.password || "") === cur;
    const n1Ok = n1.length >= 6;
    const n2Ok = n1 === n2;

    setHidden(curPwErr, curOk);
    setHidden(newPwErr, n1Ok);
    setHidden(newPw2Err, n2Ok);

    if (!curOk || !n1Ok || !n2Ok) return;

    r.users[r.idx] = { ...r.user, password: n1 };
    saveUsers(r.users);

    if (curPw) curPw.value = "";
    if (newPw) newPw.value = "";
    if (newPw2) newPw2.value = "";

    setHidden(pwOk, false);
  });
})();
