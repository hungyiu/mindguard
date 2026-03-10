(function () {
  const tbody = document.getElementById("alertsTbody");
  const empty = document.getElementById("alertsEmpty");
  const pill = document.getElementById("alertsCountPill");

  const search = document.getElementById("alertSearch");
  const severityFilter = document.getElementById("severityFilter");
  const timeFilter = document.getElementById("timeFilter");
  const resetBtn = document.getElementById("resetAlertsBtn");

  if (!tbody) return;

  // Dummy alerts (static frontend demo)
  // timeKey is a simplified label for filtering (today/yesterday/week)
  const alerts = [
    {
      time: "Today 10:25",
      timeKey: "today",
      childId: "CH003",
      childName: "Ryan Lee",
      keyword: "self-harm",
      context: "“I want to hurt myself…”",
      severity: "high"
    },
    {
      time: "Today 09:10",
      timeKey: "today",
      childId: "CH002",
      childName: "Mia Chan",
      keyword: "hopeless",
      context: "“Nothing will get better…”",
      severity: "medium"
    },
    {
      time: "Yesterday 21:40",
      timeKey: "yesterday",
      childId: "CH003",
      childName: "Ryan Lee",
      keyword: "suicide",
      context: "“I don’t want to live…”",
      severity: "high"
    },
    {
      time: "Yesterday 19:05",
      timeKey: "yesterday",
      childId: "CH002",
      childName: "Mia Chan",
      keyword: "panic",
      context: "“I can’t breathe, I’m scared…”",
      severity: "medium"
    },
    {
      time: "3 days ago",
      timeKey: "week",
      childId: "CH005",
      childName: "Jayden Ho",
      keyword: "angry",
      context: "“I hate everyone today…”",
      severity: "low"
    },
    {
      time: "6 days ago",
      timeKey: "week",
      childId: "CH001",
      childName: "Alex Wong",
      keyword: "crying",
      context: "“I cried a lot last night…”",
      severity: "low"
    }
  ];

  function sevLabel(s) {
    if (s === "high") return "High";
    if (s === "medium") return "Medium";
    return "Low";
  }

  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function render(list) {
    tbody.innerHTML = "";

    if (pill) pill.textContent = list.length + " alerts";
    if (empty) empty.hidden = list.length !== 0;

    list.forEach((a) => {
      const tr = document.createElement("tr");

      tr.innerHTML = `
        <td>
          <strong>${esc(a.time)}</strong>
          <div class="smallmuted">${esc(a.childId)}</div>
        </td>
        <td>
          <strong>${esc(a.childName)}</strong>
          <div class="smallmuted">${esc(a.childId)}</div>
        </td>
        <td><span class="kw">${esc(a.keyword)}</span></td>
        <td class="muted">${esc(a.context)}</td>
        <td><span class="sev sev--${esc(a.severity)}">${sevLabel(a.severity)}</span></td>
        <td>
          <button class="linkbtn" data-open="${esc(a.childId)}">Open Profile</button>
        </td>
      `;

      tbody.appendChild(tr);
    });

    // Row actions
    tbody.querySelectorAll("[data-open]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const id = btn.getAttribute("data-open");
        location.href = "child-detail.html?id=" + encodeURIComponent(id);
      });
    });
  }

  function applyFilters() {
    const q = (search?.value || "").trim().toLowerCase();
    const sev = severityFilter?.value || "all";
    const t = timeFilter?.value || "all";

    const filtered = alerts.filter((a) => {
      const matchesSearch =
        !q ||
        a.childName.toLowerCase().includes(q) ||
        a.childId.toLowerCase().includes(q) ||
        a.keyword.toLowerCase().includes(q) ||
        a.context.toLowerCase().includes(q);

      const matchesSeverity = (sev === "all") || (a.severity === sev);

      // Time logic:
      // - "today" matches only today
      // - "yesterday" matches only yesterday
      // - "week" matches week + today + yesterday (so it feels natural)
      let matchesTime = true;
      if (t === "today") matchesTime = a.timeKey === "today";
      else if (t === "yesterday") matchesTime = a.timeKey === "yesterday";
      else if (t === "week") matchesTime = (a.timeKey === "week" || a.timeKey === "today" || a.timeKey === "yesterday");

      return matchesSearch && matchesSeverity && matchesTime;
    });

    render(filtered);
  }

  // Events
  search?.addEventListener("input", applyFilters);
  severityFilter?.addEventListener("change", applyFilters);
  timeFilter?.addEventListener("change", applyFilters);

  resetBtn?.addEventListener("click", () => {
    if (search) search.value = "";
    if (severityFilter) severityFilter.value = "all";
    if (timeFilter) timeFilter.value = "all";
    applyFilters();
  });

  // Initial render
  render(alerts);
})();
