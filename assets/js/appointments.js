(function () {
  const children = [
    { id: "CH001", name: "Alex Wong", age: 10 },
    { id: "CH002", name: "Mia Chan", age: 12 },
    { id: "CH003", name: "Ryan Lee", age: 11 },
    { id: "CH004", name: "Sophie Lam", age: 9 },
    { id: "CH005", name: "Jayden Ho", age: 13 },
    { id: "CH006", name: "Emma Ng", age: 10 }
  ];

  const STORAGE_KEY = "appointments_v1";

  const apptPill = document.getElementById("apptPill");
  const apptSearch = document.getElementById("apptSearch");
  const childPick = document.getElementById("childPick");
  const selectedChildBox = document.getElementById("selectedChildBox");

  const apptDate = document.getElementById("apptDate");
  const apptDuration = document.getElementById("apptDuration");
  const timeSlots = document.getElementById("timeSlots");

  const modeOffline = document.getElementById("modeOffline");
  const modeOnline = document.getElementById("modeOnline");

  const createBtn = document.getElementById("createApptBtn");
  const clearBtn = document.getElementById("clearApptBtn");
  const msgBox = document.getElementById("apptMessage");

  const tbody = document.getElementById("apptTbody");
  const empty = document.getElementById("apptEmpty");

  if (!childPick || !timeSlots || !tbody) return;

  let selectedTime = "";
  let isOnline = "N"; // match reference behavior (Y/N) :contentReference[oaicite:5]{index=5}

  function esc(s) {
    return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  function todayISO() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  }

  function loadAppointments() {
    try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || "[]"); }
    catch { return []; }
  }

  function saveAppointments(list) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
  }

  // 09:30–17:30, 30-min steps (matches reference) :contentReference[oaicite:6]{index=6}
  function generateSlots() {
    const slots = [];
    let h = 9, m = 30;
    while (true) {
      const hh = String(h).padStart(2, "0");
      const mm = String(m).padStart(2, "0");
      slots.push(`${hh}:${mm}`);
      if (h === 17 && m === 30) break;
      m += 30;
      if (m >= 60) { m = 0; h += 1; }
    }
    return slots;
  }

  function renderSlots() {
    timeSlots.innerHTML = "";
    generateSlots().forEach((t) => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "timeslot" + (t === selectedTime ? " is-selected" : "");
      btn.textContent = t;

      btn.addEventListener("click", () => {
        selectedTime = t;
        renderSlots();
      });

      timeSlots.appendChild(btn);
    });
  }

  function fillChildren(selectEl, list) {
    selectEl.innerHTML = "";
    list.forEach((c) => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.id})`;
      selectEl.appendChild(opt);
    });
  }

  function getSelectedChild() {
    const id = childPick.value;
    return children.find(c => c.id === id) || children[0];
  }

  function renderSelectedChild() {
    const c = getSelectedChild();
    selectedChildBox.innerHTML = `
      <div class="selectedbox__title">Selected Child</div>
      <div class="selectedbox__row"><span class="muted">Name</span><strong>${esc(c.name)}</strong></div>
      <div class="selectedbox__row"><span class="muted">ID</span><strong>${esc(c.id)}</strong></div>
      <div class="selectedbox__row"><span class="muted">Age</span><strong>${esc(c.age)}</strong></div>
    `;
  }

  function setMode(online) {
    isOnline = online ? "Y" : "N";
    modeOnline.classList.toggle("is-active", online);
    modeOffline.classList.toggle("is-active", !online);
  }

  function showMessage(text, type) {
    if (!msgBox) return;
    msgBox.hidden = false;
    msgBox.className = "messagebox " + (type === "success" ? "messagebox--success" : "messagebox--error");
    msgBox.textContent = text;
  }

  function clearMessage() {
    if (!msgBox) return;
    msgBox.hidden = true;
    msgBox.textContent = "";
  }

  // meeting code behavior mirrors reference: only if online :contentReference[oaicite:7]{index=7}
  function generateMeetingCode() {
    const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    let out = "";
    for (let i = 0; i < 6; i++) out += chars[Math.floor(Math.random() * chars.length)];
    return out;
  }

  function renderAppointments() {
    const appts = loadAppointments();
    tbody.innerHTML = "";

    if (apptPill) apptPill.textContent = appts.length + " scheduled";
    if (empty) empty.hidden = appts.length !== 0;

    appts
      .slice()
      .sort((a, b) => (a.date + " " + a.time).localeCompare(b.date + " " + b.time))
      .forEach((a) => {
        const tr = document.createElement("tr");

        tr.innerHTML = `
          <td><strong>${esc(a.date)}</strong></td>
          <td>${esc(a.time)}</td>
          <td>
            <strong>${esc(a.childName)}</strong>
            <div class="smallmuted">${esc(a.childId)}</div>
          </td>
          <td>${esc(a.duration)} mins</td>
          <td>
            <span class="sev sev--${a.isOnline === "Y" ? "medium" : "low"}">
              ${a.isOnline === "Y" ? "Online" : "Offline"}
            </span>
          </td>
          <td>
            ${a.meetingCode
              ? `<span class="kw">${esc(a.meetingCode)}</span>`
              : `<span class="muted">—</span>`}
          </td>
          <td>
            <button class="linkbtn" data-view="${esc(a.id)}" type="button">
              View
            </button>
          </td>
        `;

        tbody.appendChild(tr);
      });

    // ✅ Bind AFTER rows exist
    tbody.querySelectorAll("[data-view]").forEach((btn) => {
      btn.addEventListener("click", () => {
        openDetailModal(btn.getAttribute("data-view"));
      });
    });
  }


  function createAppointment() {
    clearMessage();

    const c = getSelectedChild();
    const date = (apptDate.value || "").trim();
    const duration = parseInt(apptDuration.value || "30", 10);

    // Required fields like reference: patientId/date/time/duration/isOnline :contentReference[oaicite:8]{index=8}
    if (!date || !selectedTime || !duration) {
      showMessage("Please fill in date, time slot, and duration.", "error");
      return;
    }

    // Basic: prevent past dates (reference sets min=today) :contentReference[oaicite:9]{index=9}
    if (date < todayISO()) {
      showMessage("Date cannot be in the past.", "error");
      return;
    }

    const appts = loadAppointments();

    // Basic conflict check for same child/date/time
    const conflict = appts.some(a => a.childId === c.id && a.date === date && a.time === selectedTime);
    if (conflict) {
      showMessage("This child already has an appointment at that time.", "error");
      return;
    }

    const meetingCode = (isOnline === "Y") ? generateMeetingCode() : "";

    appts.push({
      id: "A_" + Date.now(),
      childId: c.id,
      childName: c.name,
      date,
      time: selectedTime,
      duration,
      isOnline,
      meetingCode
    });

    saveAppointments(appts);

    showMessage(
      isOnline === "Y"
        ? `Appointment scheduled successfully. Meeting code: ${meetingCode}`
        : "Appointment scheduled successfully.",
      "success"
    );

    // Reset form partial
    selectedTime = "";
    renderSlots();
    renderAppointments();
  }

  function applyChildSearch() {
    const q = (apptSearch?.value || "").trim().toLowerCase();
    const filtered = children.filter(c => {
      if (!q) return true;
      return c.name.toLowerCase().includes(q) || c.id.toLowerCase().includes(q);
    });

    fillChildren(childPick, filtered.length ? filtered : children);
    renderSelectedChild();
  }

  // Init
  fillChildren(childPick, children);
  apptDate.value = todayISO();
  renderSelectedChild();
  renderSlots();
  setMode(false);
  renderAppointments();

  // Events
  apptSearch?.addEventListener("input", applyChildSearch);
  childPick.addEventListener("change", () => { renderSelectedChild(); clearMessage(); });

  modeOffline?.addEventListener("click", () => setMode(false));
  modeOnline?.addEventListener("click", () => setMode(true));

  createBtn?.addEventListener("click", createAppointment);
  clearBtn?.addEventListener("click", () => {
    apptSearch.value = "";
    fillChildren(childPick, children);
    apptDate.value = todayISO();
    apptDuration.value = "30";
    selectedTime = "";
    setMode(false);
    renderSelectedChild();
    renderSlots();
    clearMessage();
  });

  // Detail modal refs
const detailModal = document.getElementById("apptDetailModal");
const closeDetailModalBtn = document.getElementById("closeDetailModalBtn");

const detailTitle = document.getElementById("detailTitle");
const detailSub = document.getElementById("detailSub");
const detailDuration = document.getElementById("detailDuration");
const detailMode = document.getElementById("detailMode");
const detailStatus = document.getElementById("detailStatus");

const onlinePanel = document.getElementById("onlinePanel");
const offlinePanel = document.getElementById("offlinePanel");

const detailMeetingCode = document.getElementById("detailMeetingCode");
const detailMeetingLink = document.getElementById("detailMeetingLink");

const copyMeetingLinkBtn = document.getElementById("copyMeetingLinkBtn");
const copyMeetingCodeBtn = document.getElementById("copyMeetingCodeBtn");
const joinMeetingBtn = document.getElementById("joinMeetingBtn");

const locationType = document.getElementById("locationType");
const locationNote = document.getElementById("locationNote");
const locationNoteRow = document.getElementById("locationNoteRow");
const saveLocationBtn = document.getElementById("saveLocationBtn");

const openChildFromDetailBtn = document.getElementById("openChildFromDetailBtn");
const markCompletedBtn = document.getElementById("markCompletedBtn");
const cancelApptBtn = document.getElementById("cancelApptBtn");

let activeApptId = null;

function openDetailModal(apptId) {
  const appts = loadAppointments();
  const a = appts.find(x => x.id === apptId);
  if (!a) return;

  activeApptId = apptId;

  detailTitle.textContent = `${a.childName} (${a.childId})`;
  detailSub.textContent = `${a.date} • ${a.time}`;
  detailDuration.textContent = `${a.duration} mins`;
  detailMode.textContent = a.isOnline === "Y" ? "Online" : "Offline";
  detailStatus.textContent = (a.status || "scheduled");

  // Toggle panels
  if (a.isOnline === "Y") {
    onlinePanel.hidden = false;
    offlinePanel.hidden = true;

    const link = `https://mindbuddy.app/meet/${a.meetingCode}`;
    detailMeetingCode.textContent = a.meetingCode;
    detailMeetingLink.textContent = link;

    copyMeetingLinkBtn.onclick = () => navigator.clipboard.writeText(link);
    copyMeetingCodeBtn.onclick = () => navigator.clipboard.writeText(a.meetingCode);
    joinMeetingBtn.onclick = () => {
      window.open(`meeting.html?code=${a.meetingCode}`, "_blank");
    };

  } else {
    onlinePanel.hidden = true;
    offlinePanel.hidden = false;

    locationType.value = a.locationType || "";
    locationNote.value = a.locationNote || "";
    locationNoteRow.hidden = locationType.value !== "other";

    locationType.onchange = () => {
      locationNoteRow.hidden = locationType.value !== "other";
    };

    saveLocationBtn.onclick = () => {
      a.locationType = locationType.value;
      a.locationNote = locationNote.value;
      saveAppointments(appts);
      alert("Location saved (demo).");
    };
  }

  openChildFromDetailBtn.onclick = () => {
    location.href = `child-detail.html?id=${encodeURIComponent(a.childId)}`;
  };

  markCompletedBtn.onclick = () => updateStatus("completed");
  cancelApptBtn.onclick = () => updateStatus("cancelled");

  detailModal.hidden = false;
}

function closeDetailModal() {
  detailModal.hidden = true;
  activeApptId = null;
}

closeDetailModalBtn?.addEventListener("click", closeDetailModal);
detailModal?.addEventListener("click", (e) => {
  if (e.target === detailModal) closeDetailModal();
});

function updateStatus(newStatus) {
  if (!activeApptId) return;
  const appts = loadAppointments();
  const idx = appts.findIndex(x => x.id === activeApptId);
  if (idx === -1) return;

  appts[idx].status = newStatus;
  saveAppointments(appts);
  closeDetailModal();
  renderAppointments();
}

})();
