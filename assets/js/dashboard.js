(function () {
  "use strict";

  // ---------- Helpers ----------
  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function getCurrentUser() {
    try {
      return JSON.parse(localStorage.getItem("currentUser") || "null") || null;
    } catch {
      return null;
    }
  }

  function loadAppointments() {
    try {
      return JSON.parse(localStorage.getItem("appointments_v1") || "[]");
    } catch {
      return [];
    }
  }

  function isSameDayISO(a, b) {
    return a.getFullYear() === b.getFullYear() &&
      a.getMonth() === b.getMonth() &&
      a.getDate() === b.getDate();
  }

  // ---------- User chip ----------
  const u = getCurrentUser();
  const dashUserName = document.getElementById("dashUserName");
  const dashUserRole = document.getElementById("dashUserRole");
  if (dashUserName) dashUserName.textContent = u?.name || "Supporter";
  if (dashUserRole) dashUserRole.textContent = (u?.role || "Role").toUpperCase();

  // ---------- “Real system” note pill ----------
  const envPill = document.getElementById("dashEnvPill");
  if (envPill) envPill.textContent = "Frontend • Data Integration Pending";

  // ---------- Data sources ----------
  // Children list is not stored globally in your current build,
  // so we keep a safe local list for KPI display until backend connects.
  const children = [
    { id: "CH001", name: "Alex Wong" },
    { id: "CH002", name: "Mia Chan" },
    { id: "CH003", name: "Ryan Lee" },
    { id: "CH004", name: "Sophie Lam" },
    { id: "CH005", name: "Jayden Ho" },
    { id: "CH006", name: "Emma Ng" }
  ];

  // Alerts are not stored in localStorage yet in your current build,
  // so we fallback to safe seed alerts (will be replaced by backend later).
  const alerts = [
    { time: "Today 10:25", timeKey: "today", childId: "CH003", childName: "Ryan Lee", keyword: "self-harm", severity: "high" },
    { time: "Today 09:10", timeKey: "today", childId: "CH002", childName: "Mia Chan", keyword: "hopeless", severity: "medium" },
    { time: "Yesterday 21:40", timeKey: "yesterday", childId: "CH003", childName: "Ryan Lee", keyword: "suicide", severity: "high" },
    { time: "3 days ago", timeKey: "week", childId: "CH005", childName: "Jayden Ho", keyword: "angry", severity: "low" }
  ];

  // Appointments (real localStorage data if user created them)
  const appts = loadAppointments();

  // ---------- KPIs ----------
  const activeChildren = children.length;

  const alertsToday = alerts.filter(a => a.timeKey === "today").length;

  // Avg mood is a placeholder until mood data is integrated
  const avgMood = "—";

  const upcoming = appts
    .filter(a => (a.status || "scheduled") === "scheduled")
    .slice()
    .sort((a, b) => (a.date + " " + a.time).localeCompare(b.date + " " + b.time));

  const kpiActiveChildren = document.getElementById("kpiActiveChildren");
  const kpiAlertsToday = document.getElementById("kpiAlertsToday");
  const kpiAvgMood = document.getElementById("kpiAvgMood");
  const kpiUpcoming = document.getElementById("kpiUpcoming");

  if (kpiActiveChildren) kpiActiveChildren.textContent = String(activeChildren);
  if (kpiAlertsToday) kpiAlertsToday.textContent = String(alertsToday);
  if (kpiAvgMood) kpiAvgMood.textContent = avgMood;
  if (kpiUpcoming) kpiUpcoming.textContent = String(upcoming.length);

  const kpiActiveHint = document.getElementById("kpiActiveHint");
  const kpiAlertsHint = document.getElementById("kpiAlertsHint");
  const kpiMoodHint = document.getElementById("kpiMoodHint");
  const kpiUpcomingHint = document.getElementById("kpiUpcomingHint");

  if (kpiActiveHint) kpiActiveHint.textContent = "Children currently registered in the panel.";
  if (kpiAlertsHint) kpiAlertsHint.textContent = "Flags detected in recent child conversations.";
  if (kpiMoodHint) kpiMoodHint.textContent = "Will populate from AI mood scoring pipeline.";
  if (kpiUpcomingHint) kpiUpcomingHint.textContent = "Scheduled sessions from Appointments.";

  // ---------- Chart placeholder ----------
  // Uses your existing charts.js function
  const moodTrendChart = document.getElementById("moodTrendChart");
  if (moodTrendChart && typeof renderBarPlaceholder === "function") {
    renderBarPlaceholder(moodTrendChart, [3, 4, 2, 4, 5, 3, 4]);
  }

  // ---------- Recent alerts table ----------
  const alertsTbody = document.getElementById("recentAlertsTbody");
  const alertsEmpty = document.getElementById("alertsEmpty");

  function sevLabel(k) {
    if (k === "high") return "High";
    if (k === "medium") return "Medium";
    return "Low";
  }

  if (alertsTbody) {
    alertsTbody.innerHTML = "";
    const top = alerts.slice(0, 6);

    if (alertsEmpty) alertsEmpty.hidden = top.length !== 0;

    top.forEach(a => {
      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td>${esc(a.time)}</td>
        <td>
          <strong>${esc(a.childName)}</strong>
          <div class="muted" style="font-size:12px;">${esc(a.childId)}</div>
        </td>
        <td>${esc(a.keyword)}</td>
        <td><span class="sev sev--${esc(a.severity)}">${sevLabel(a.severity)}</span></td>
      `;
      alertsTbody.appendChild(tr);
    });
  }

  // ---------- Upcoming appointments table ----------
  const apptsTbody = document.getElementById("upcomingApptsTbody");
  const apptsEmpty = document.getElementById("apptsEmpty");

  if (apptsTbody) {
    apptsTbody.innerHTML = "";
    const top = upcoming.slice(0, 5);

    if (apptsEmpty) apptsEmpty.hidden = top.length !== 0;

    top.forEach(a => {
      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td><strong>${esc(a.date)}</strong></td>
        <td>${esc(a.time)}</td>
        <td>
          <strong>${esc(a.childName)}</strong>
          <div class="muted" style="font-size:12px;">${esc(a.childId)}</div>
        </td>
        <td>${a.isOnline === "Y" ? "Online" : "Offline"}</td>
      `;
      apptsTbody.appendChild(tr);
    });
  }

  // ---------- Mini calendar ----------
  const miniCal = document.getElementById("miniCal");
  const calMonthLabel = document.getElementById("calMonthLabel");
  const calPrevBtn = document.getElementById("calPrevBtn");
  const calNextBtn = document.getElementById("calNextBtn");

  let view = new Date();
  view.setDate(1);

  function apptsByDay(year, monthIndex) {
    const map = new Map(); // key: YYYY-MM-DD -> { hasAppt, hasOnline }
    appts.forEach(a => {
      if (!a.date) return;
      const [yy, mm, dd] = a.date.split("-").map(Number);
      if (!yy || !mm || !dd) return;

      const d = new Date(yy, mm - 1, dd);
      if (d.getFullYear() !== year || d.getMonth() !== monthIndex) return;
      const key = a.date;
      const prev = map.get(key) || { hasAppt: false, hasOnline: false };
      prev.hasAppt = true;
      if (a.isOnline === "Y") prev.hasOnline = true;
      map.set(key, prev);
    });
    return map;
  }

  function renderMiniCal() {
    if (!miniCal) return;

    const year = view.getFullYear();
    const month = view.getMonth();
    const today = new Date();

    const monthName = view.toLocaleString(undefined, { month: "long", year: "numeric" });
    if (calMonthLabel) calMonthLabel.textContent = monthName;

    const daysMap = apptsByDay(year, month);

    const firstDay = new Date(year, month, 1);
    const startDow = firstDay.getDay(); // 0 Sun
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    // previous month fill
    const prevDays = new Date(year, month, 0).getDate();

    const dows = ["S","M","T","W","T","F","S"];

    let html = `<div class="mini-cal__grid">`;
    dows.forEach(d => html += `<div class="mini-cal__dow">${d}</div>`);

    // 6 weeks * 7 = 42 cells (nice stable layout)
    for (let cell = 0; cell < 42; cell++) {
      const dayNum = cell - startDow + 1;
      let label = "";
      let muted = false;
      let dateKey = null;

      if (dayNum < 1) {
        label = String(prevDays + dayNum);
        muted = true;
      } else if (dayNum > daysInMonth) {
        label = String(dayNum - daysInMonth);
        muted = true;
      } else {
        label = String(dayNum);
        dateKey = `${year}-${String(month + 1).padStart(2, "0")}-${String(dayNum).padStart(2, "0")}`;
      }

      const isToday = dateKey ? isSameDayISO(new Date(year, month, dayNum), today) : false;
      const mark = dateKey ? daysMap.get(dateKey) : null;

      const cls = [
        "mini-cal__day",
        muted ? "is-muted" : "",
        isToday ? "is-today" : ""
      ].filter(Boolean).join(" ");

      html += `<div class="${cls}">${label}`;

      if (mark?.hasAppt) {
        html += `<span class="mini-cal__dot ${mark.hasOnline ? "is-online" : ""}"></span>`;
      }

      html += `</div>`;
    }

    html += `</div>`;
    miniCal.innerHTML = html;
  }

  calPrevBtn?.addEventListener("click", () => {
    view.setMonth(view.getMonth() - 1);
    renderMiniCal();
  });
  calNextBtn?.addEventListener("click", () => {
    view.setMonth(view.getMonth() + 1);
    renderMiniCal();
  });

  renderMiniCal();

  // ---------- Search (lightweight UX only) ----------
  const dashSearch = document.getElementById("dashSearch");
  dashSearch?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      // For now, just route to children page with the query (simple flow)
      const q = (dashSearch.value || "").trim();
      if (q) {
        location.href = "children.html";
      }
    }
  });

})();
