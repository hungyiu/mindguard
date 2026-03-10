(function () {
  const APPT_KEY = "appointments_v1"; // same storage used by appointments.js

  const calPill = document.getElementById("calPill");

  const viewDailyBtn = document.getElementById("viewDailyBtn");
  const viewMonthlyBtn = document.getElementById("viewMonthlyBtn");

  const dailyNav = document.getElementById("dailyNav");
  const monthNav = document.getElementById("monthNav");

  const prevDayBtn = document.getElementById("prevDayBtn");
  const nextDayBtn = document.getElementById("nextDayBtn");
  const todayBtn = document.getElementById("todayBtn");
  const datePicker = document.getElementById("datePicker");

  const prevMonthBtn = document.getElementById("prevMonthBtn");
  const nextMonthBtn = document.getElementById("nextMonthBtn");
  const currentMonthBtn = document.getElementById("currentMonthBtn");
  const monthLabel = document.getElementById("monthLabel");

  const dailyView = document.getElementById("dailyView");
  const monthlyView = document.getElementById("monthlyView");

  const dailyTitle = document.getElementById("dailyTitle");
  const dailySlots = document.getElementById("dailySlots");
  const monthGrid = document.getElementById("monthGrid");

  // Modal
  const apptModal = document.getElementById("apptModal");
  const closeModalBtn = document.getElementById("closeModalBtn");
  const modalTitle = document.getElementById("modalTitle");
  const modalSub = document.getElementById("modalSub");
  const modalBody = document.getElementById("modalBody");
  const openChildBtn = document.getElementById("openChildBtn");
  const markDoneBtn = document.getElementById("markDoneBtn");
  const cancelBtn = document.getElementById("cancelBtn");

  if (!datePicker || !dailySlots || !monthGrid) return;

  let viewMode = "daily"; // daily | monthly
  let selectedDate = isoToday(); // YYYY-MM-DD
  let selectedMonth = { y: new Date().getFullYear(), m: new Date().getMonth() }; // m: 0-11

  let activeApptId = null;

  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function isoToday() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  }

  function loadAppts() {
    try { return JSON.parse(localStorage.getItem(APPT_KEY) || "[]"); }
    catch { return []; }
  }

  function saveAppts(list) {
    localStorage.setItem(APPT_KEY, JSON.stringify(list));
  }

  // Generate 09:30–17:30 slots (align with your booking page)
  function generateSlots() {
    const slots = [];
    let h = 9, m = 30;
    while (true) {
      slots.push(`${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}`);
      if (h === 17 && m === 30) break;
      m += 30;
      if (m >= 60) { m = 0; h += 1; }
    }
    return slots;
  }

  // Status model (frontend)
  // reference uses waiting/confirmed/cancelled/finished/no-show :contentReference[oaicite:3]{index=3}
  // we’ll keep simple: scheduled/completed/cancelled
  function statusLabel(s) {
    if (s === "completed") return "Completed";
    if (s === "cancelled") return "Cancelled";
    return "Scheduled";
  }

  function typeLabel(isOnline) {
    return isOnline === "Y" ? "Online" : "Offline";
  }

  function apptsForDate(dateISO) {
    const appts = loadAppts();
    return appts.filter(a => a.date === dateISO);
  }

  function renderDaily() {
    datePicker.value = selectedDate;
    if (dailyTitle) dailyTitle.textContent = selectedDate;

    const appts = apptsForDate(selectedDate);
    if (calPill) calPill.textContent = `${appts.length} appointment(s) on ${selectedDate}`;

    // group by time
    const byTime = {};
    appts.forEach(a => {
      const t = a.time || "";
      if (!byTime[t]) byTime[t] = [];
      byTime[t].push(a);
    });

    dailySlots.innerHTML = "";

    generateSlots().forEach((t) => {
      const row = document.createElement("div");
      row.className = "cal-row";

      const timeCol = document.createElement("div");
      timeCol.className = "cal-time";
      timeCol.textContent = t;

      const eventsCol = document.createElement("div");
      eventsCol.className = "cal-events";

      (byTime[t] || []).forEach((a) => {
        const status = a.status || "scheduled";
        const ev = document.createElement("div");
        ev.className =
          "cal-event " +
          (a.isOnline === "Y" ? "cal-event--online" : "cal-event--offline") +
          " cal-event--" + status;

        ev.innerHTML = `
          <div class="cal-event__title"><strong>${esc(a.childName || a.childId)}</strong> (${esc(a.childId)})</div>
          <div class="cal-event__meta">${esc(typeLabel(a.isOnline))} • ${esc(a.duration)} mins • ${esc(statusLabel(status))}</div>
        `;

        ev.addEventListener("click", () => openModal(a.id));
        eventsCol.appendChild(ev);
      });

      row.appendChild(timeCol);
      row.appendChild(eventsCol);
      dailySlots.appendChild(row);
    });
  }

  function monthName(y, m) {
    const d = new Date(y, m, 1);
    return d.toLocaleString(undefined, { month: "long", year: "numeric" });
  }

  function renderMonthly() {
    const y = selectedMonth.y;
    const m = selectedMonth.m;

    if (monthLabel) monthLabel.textContent = monthName(y, m);

    // Build 6x7 grid (42 cells) like reference monthly view :contentReference[oaicite:4]{index=4}
    const firstOfMonth = new Date(y, m, 1);
    const start = new Date(firstOfMonth);
    start.setDate(1 - start.getDay()); // go back to Sunday

    const appts = loadAppts();
    monthGrid.innerHTML = "";

    for (let i = 0; i < 42; i++) {
      const d = new Date(start);
      d.setDate(start.getDate() + i);

      const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
      const isCurrentMonth = d.getMonth() === m;
      const isToday = iso === isoToday();

      const cell = document.createElement("div");
      cell.className = "daycell" + (isCurrentMonth ? "" : " daycell--other") + (isToday ? " daycell--today" : "");

      const top = document.createElement("div");
      top.className = "daycell__top";
      top.innerHTML = `<div class="daycell__num">${d.getDate()}</div>`;

      const markers = document.createElement("div");
      markers.className = "daycell__markers";

      const dayAppts = appts.filter(a => a.date === iso);
      dayAppts.slice(0, 4).forEach(a => {
        const dot = document.createElement("div");
        dot.className = "marker " + (a.isOnline === "Y" ? "marker--online" : "marker--offline");
        dot.title = `${a.time} ${a.childName || a.childId}`;
        markers.appendChild(dot);
      });

      if (dayAppts.length > 4) {
        const more = document.createElement("div");
        more.className = "marker marker--more";
        more.textContent = "+" + (dayAppts.length - 4);
        markers.appendChild(more);
      }

      cell.appendChild(top);
      cell.appendChild(markers);

      // click = open daily view for that date (same idea as reference viewDailyCalendar) :contentReference[oaicite:5]{index=5}
      cell.addEventListener("click", () => {
        selectedDate = iso;
        setView("daily");
        renderAll();
      });

      monthGrid.appendChild(cell);
    }

    if (calPill) calPill.textContent = `Month: ${monthName(y, m)}`;
  }

  function setView(mode) {
    viewMode = mode;

    viewDailyBtn.classList.toggle("is-active", mode === "daily");
    viewMonthlyBtn.classList.toggle("is-active", mode === "monthly");

    dailyNav.hidden = mode !== "daily";
    monthNav.hidden = mode !== "monthly";

    dailyView.hidden = mode !== "daily";
    monthlyView.hidden = mode !== "monthly";
  }

  function addDays(iso, offset) {
    const d = new Date(iso);
    d.setDate(d.getDate() + offset);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
  }

  function openModal(apptId) {
    const appts = loadAppts();
    const a = appts.find(x => x.id === apptId);
    if (!a) return;

    activeApptId = apptId;

    const status = a.status || "scheduled";
    if (modalTitle) modalTitle.textContent = `${a.childName || a.childId} (${a.childId})`;
    if (modalSub) modalSub.textContent = `${a.date} • ${a.time} • ${typeLabel(a.isOnline)} • ${statusLabel(status)}`;

    const meeting = a.meetingCode ? `<span class="kw">${esc(a.meetingCode)}</span>` : `<span class="muted">—</span>`;

    modalBody.innerHTML = `
      <div class="kv">
        <div class="kv__row"><span class="kv__k">Duration</span><span class="kv__v">${esc(a.duration)} mins</span></div>
        <div class="kv__row"><span class="kv__k">Mode</span><span class="kv__v">${esc(typeLabel(a.isOnline))}</span></div>
        <div class="kv__row"><span class="kv__k">Meeting Code</span><span class="kv__v">${meeting}</span></div>
        <div class="kv__row"><span class="kv__k">Status</span><span class="kv__v">${esc(statusLabel(status))}</span></div>
      </div>
    `;

    apptModal.hidden = false;
  }

  function closeModal() {
    apptModal.hidden = true;
    activeApptId = null;
  }

  function updateStatus(newStatus) {
    if (!activeApptId) return;
    const appts = loadAppts();
    const idx = appts.findIndex(x => x.id === activeApptId);
    if (idx === -1) return;

    appts[idx].status = newStatus;
    saveAppts(appts);

    closeModal();
    renderAll();
  }

  function renderAll() {
    if (viewMode === "daily") renderDaily();
    else renderMonthly();
  }

  // --- Events ---
  viewDailyBtn.addEventListener("click", () => { setView("daily"); renderAll(); });
  viewMonthlyBtn.addEventListener("click", () => { setView("monthly"); renderAll(); });

  prevDayBtn.addEventListener("click", () => { selectedDate = addDays(selectedDate, -1); renderAll(); });
  nextDayBtn.addEventListener("click", () => { selectedDate = addDays(selectedDate, 1); renderAll(); });
  todayBtn.addEventListener("click", () => { selectedDate = isoToday(); renderAll(); });

  datePicker.addEventListener("change", () => {
    selectedDate = datePicker.value || isoToday();
    renderAll();
  });

  prevMonthBtn.addEventListener("click", () => {
    const d = new Date(selectedMonth.y, selectedMonth.m, 1);
    d.setMonth(d.getMonth() - 1);
    selectedMonth = { y: d.getFullYear(), m: d.getMonth() };
    renderAll();
  });

  nextMonthBtn.addEventListener("click", () => {
    const d = new Date(selectedMonth.y, selectedMonth.m, 1);
    d.setMonth(d.getMonth() + 1);
    selectedMonth = { y: d.getFullYear(), m: d.getMonth() };
    renderAll();
  });

  currentMonthBtn.addEventListener("click", () => {
    const d = new Date();
    selectedMonth = { y: d.getFullYear(), m: d.getMonth() };
    renderAll();
  });

  closeModalBtn?.addEventListener("click", closeModal);
  apptModal.addEventListener("click", (e) => {
    if (e.target === apptModal) closeModal();
  });

  openChildBtn.addEventListener("click", () => {
    if (!activeApptId) return;
    const a = loadAppts().find(x => x.id === activeApptId);
    if (!a) return;
    location.href = "child-detail.html?id=" + encodeURIComponent(a.childId);
  });

  markDoneBtn.addEventListener("click", () => updateStatus("completed"));
  cancelBtn.addEventListener("click", () => updateStatus("cancelled"));

  // Init
  datePicker.value = selectedDate;
  setView("daily");
  renderAll();
})();
