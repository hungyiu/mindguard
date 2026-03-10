/* child-detail.js
   Supporter Panel (static demo)
   - Child profile rendering
   - Tabs (hash routing)
   - Notes (localStorage per child)
   - Record History (localStorage per child + modal)
   - Charts placeholders
*/

(function () {
  "use strict";

  // -------------------------
  // Helpers
  // -------------------------
  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function cap(s) {
    return (s || "").charAt(0).toUpperCase() + (s || "").slice(1);
  }

  function typeLabel(t) {
    if (t === "session") return "Session";
    if (t === "incident") return "Incident";
    return "Observation";
  }

  function riskScore(r) {
    if (r === "high") return 3;
    if (r === "medium") return 2;
    return 1;
  }

  // -------------------------
  // Child lookup (demo)
  // -------------------------
  const params = new URLSearchParams(location.search);
  const childId = (params.get("id") || "CH001").toUpperCase();

  const children = [
    { id: "CH001", name: "Alex Wong", age: 10, mood: "Stable", moodKey: "stable", risk: "Low", riskKey: "low" },
    { id: "CH002", name: "Mia Chan", age: 12, mood: "Anxious", moodKey: "anxious", risk: "Medium", riskKey: "medium" },
    { id: "CH003", name: "Ryan Lee", age: 11, mood: "Sad", moodKey: "sad", risk: "High", riskKey: "high" },
    { id: "CH004", name: "Sophia Tan", age: 9, mood: "Stable", moodKey: "stable", risk: "Low", riskKey: "low" }
  ];

  const child = children.find(c => c.id === childId) || children[0];

  // -------------------------
  // DOM refs (profile header)
  // -------------------------
  const childNameEl = document.getElementById("childName");
  const childMetaEl = document.getElementById("childMeta");
  const childIdBadgeEl = document.getElementById("childIdBadge");
  const moodBadgeEl = document.getElementById("moodBadge");
  const riskBadgeEl = document.getElementById("riskBadge");

  if (childNameEl) childNameEl.textContent = child.name;
  if (childMetaEl) childMetaEl.textContent = `${child.id} • Age ${child.age}`;
  if (childIdBadgeEl) childIdBadgeEl.textContent = `ID: ${child.id}`;

  if (moodBadgeEl) moodBadgeEl.textContent = `Mood: ${child.mood}`;
  if (riskBadgeEl) riskBadgeEl.textContent = `Risk: ${child.risk}`;

  // -------------------------
  // Recent Risk Flags (demo)
  // -------------------------
  const riskFlagsList = document.getElementById("riskFlagsList");
  const flagsByRisk = {
    low: [
      { keyword: "tired", time: "Yesterday 21:10" }
    ],
    medium: [
      { keyword: "panic", time: "Today 10:05" },
      { keyword: "can't focus", time: "Yesterday 18:22" }
    ],
    high: [
      { keyword: "self-harm", time: "Today 03:40" },
      { keyword: "want to disappear", time: "Yesterday 23:18" }
    ]
  };

  if (riskFlagsList) {
    const flags = flagsByRisk[child.riskKey] || [];
    riskFlagsList.innerHTML = "";
    flags.forEach(f => {
      const li = document.createElement("li");
      li.className = "listitem";
      li.innerHTML = `<div><strong>${esc(f.keyword)}</strong><div class="muted" style="font-size:12px;">${esc(f.time)}</div></div>`;
      riskFlagsList.appendChild(li);
    });
    if (flags.length === 0) {
      const li = document.createElement("li");
      li.className = "listitem";
      li.innerHTML = `<div><strong>No recent flags</strong><div class="muted" style="font-size:12px;">No risk keywords detected recently.</div></div>`;
      riskFlagsList.appendChild(li);
    }
  }

  // -------------------------
  // Conversation snippet + thread (demo)
  // -------------------------
  const conversationSnippet = document.getElementById("conversationSnippet");
  const chatThread = document.getElementById("chatThread");

  const demoChat = [
    { from: "Child", time: "09:12", text: "I felt nervous at school today." },
    { from: "Bot", time: "09:12", text: "Thanks for telling me. Want to try a quick breathing exercise together?" },
    { from: "Child", time: "09:13", text: "Okay… I can try." },
    { from: "Bot", time: "09:13", text: "Great. Breathe in for 4… hold for 2… out for 6." }
  ];

  if (conversationSnippet) {
    conversationSnippet.textContent = demoChat[0].text + " " + demoChat[1].text;
  }

  if (chatThread) {
    chatThread.innerHTML = "";
    demoChat.forEach(m => {
      const wrap = document.createElement("div");
      wrap.className = "msg " + (m.from === "Child" ? "msg--child" : "msg--bot");
      wrap.innerHTML = `
        <div class="msg__meta">${esc(m.from)} • ${esc(m.time)}</div>
        <p class="msg__text">${esc(m.text)}</p>
      `;
      chatThread.appendChild(wrap);
    });
  }

  // -------------------------
  // Tabs (hash routing)
  // -------------------------
  const tabButtons = Array.from(document.querySelectorAll(".tab[data-tab]"));
  const panels = Array.from(document.querySelectorAll(".tabpanel[data-panel]"));

  const VALID_TABS = ["overview", "conversations", "trends", "records", "notes"];

  let chartsRendered = false;

  function renderChartsIfNeeded() {
    if (chartsRendered) return;
    chartsRendered = true;

    // Uses charts.js helper if present
    if (typeof renderBarPlaceholder !== "function") return;

    const moodTrend = child.riskKey === "high"
      ? [2, 2, 3, 2, 1, 2, 2]
      : (child.riskKey === "medium" ? [3, 3, 4, 3, 3, 4, 3] : [4, 4, 4, 5, 4, 4, 5]);

    const emotionDist = child.riskKey === "high"
      ? [1, 1, 4, 3]
      : (child.riskKey === "medium" ? [3, 2, 3, 1] : [5, 3, 1, 1]);

    renderBarPlaceholder(document.getElementById("detailMoodChart"), moodTrend);
    renderBarPlaceholder(document.getElementById("detailEmotionChart"), emotionDist);
  }

  function setTab(key, { updateHash = true } = {}) {
    const target = VALID_TABS.includes(key) ? key : "overview";

    tabButtons.forEach(btn => {
      const active = btn.dataset.tab === target;
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-selected", active ? "true" : "false");
    });

    panels.forEach(p => {
      p.hidden = p.dataset.panel !== target;
    });

    if (target === "trends") renderChartsIfNeeded();

    if (updateHash) {
      history.replaceState(null, "", `?id=${encodeURIComponent(child.id)}#${target}`);
    }
  }

  tabButtons.forEach(btn => {
    btn.addEventListener("click", () => {
      setTab(btn.dataset.tab, { updateHash: true });
    });
  });

  function getTabFromHash() {
    return (location.hash || "#overview").replace("#", "").trim();
  }

  // On load, open hash tab if valid
  const initialTab = getTabFromHash();
  setTab(VALID_TABS.includes(initialTab) ? initialTab : "overview", { updateHash: true });

  // On hash change (back/forward)
  window.addEventListener("hashchange", () => {
    const t = getTabFromHash();
    setTab(VALID_TABS.includes(t) ? t : "overview", { updateHash: false });
  });

  // -------------------------
  // Notes (localStorage per child)
  // -------------------------
  const noteText = document.getElementById("noteText");
  const saveNoteBtn = document.getElementById("saveNoteBtn");
  const clearNoteBtn = document.getElementById("clearNoteBtn");
  const notesList = document.getElementById("notesList");

  const NOTES_KEY = "notes_" + child.id;

  function loadNotes() {
    try { return JSON.parse(localStorage.getItem(NOTES_KEY) || "[]"); }
    catch { return []; }
  }

  function saveNotes(list) {
    localStorage.setItem(NOTES_KEY, JSON.stringify(list));
  }

  function renderNotes() {
    if (!notesList) return;

    const notes = loadNotes();
    notesList.innerHTML = "";

    if (notes.length === 0) {
      const li = document.createElement("li");
      li.className = "listitem";
      li.innerHTML = `<div><strong>No notes yet.</strong><div class="muted" style="font-size:12px;">Write a note to store it locally.</div></div>`;
      notesList.appendChild(li);
      return;
    }

    notes.slice().reverse().forEach((n, idxFromEnd) => {
      const li = document.createElement("li");
      li.className = "listitem";
      li.innerHTML = `
        <div>
          <strong>${esc(n.author)}</strong>
          <div class="muted" style="font-size:12px;">${esc(n.time)}</div>
          <div style="margin-top:6px;">${esc(n.text)}</div>
        </div>
        <button class="iconbtn" data-del="${idxFromEnd}" title="Delete">✕</button>
      `;
      notesList.appendChild(li);
    });

    notesList.querySelectorAll("[data-del]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const notes = loadNotes();
        const reverseIndex = parseInt(btn.getAttribute("data-del"), 10);
        const originalIndex = (notes.length - 1) - reverseIndex;
        notes.splice(originalIndex, 1);
        saveNotes(notes);
        renderNotes();
      });
    });
  }

  saveNoteBtn?.addEventListener("click", () => {
    const text = (noteText?.value || "").trim();
    if (!text) return;

    const notes = loadNotes();
    notes.push({
      author: "Supporter",
      time: new Date().toLocaleString(),
      text
    });

    saveNotes(notes);
    if (noteText) noteText.value = "";
    renderNotes();
  });

  clearNoteBtn?.addEventListener("click", () => {
    if (noteText) noteText.value = "";
  });

  renderNotes();

  // -------------------------
  // Add Record button (go to add-record.html)
  // -------------------------
  const addRecordBtn = document.getElementById("addRecordBtn");
  addRecordBtn?.addEventListener("click", () => {
    location.href = "add-record.html?childId=" + encodeURIComponent(child.id);
  });

  // ======================================================
  // Record History (per child) + modal + filters (localStorage)
  // ======================================================
  const recordSearch = document.getElementById("recordSearch");
  const recordTypeFilter = document.getElementById("recordTypeFilter");
  const recordSort = document.getElementById("recordSort");
  const recordResetBtn = document.getElementById("recordResetBtn");

  const recordsList = document.getElementById("recordsList");
  const recordsEmpty = document.getElementById("recordsEmpty");

  const recordModal = document.getElementById("recordModal");
  const recordCloseBtn = document.getElementById("recordCloseBtn");
  const recordModalClose = document.getElementById("recordModalClose");
  const recordModalTitle = document.getElementById("recordModalTitle");
  const recordModalSub = document.getElementById("recordModalSub");
  const recordModalBody = document.getElementById("recordModalBody");
  const recordModalOpenNotes = document.getElementById("recordModalOpenNotes");

  const RECORDS_KEY = "records_" + child.id;

  function loadRecords() {
    try { return JSON.parse(localStorage.getItem(RECORDS_KEY) || "[]"); }
    catch { return []; }
  }

  function saveRecords(list) {
    localStorage.setItem(RECORDS_KEY, JSON.stringify(list));
  }

  function seedRecordsIfEmpty() {
    const existing = loadRecords();
    if (existing.length) return;

    const now = new Date();
    const mk = (daysAgo, type, risk, mood, summary, details) => {
      const d = new Date(now);
      d.setDate(d.getDate() - daysAgo);
      return {
        id: "R_" + child.id + "_" + d.getTime(), // ✅ child exists here
        iso: d.toISOString(),
        time: d.toLocaleString(),
        type,
        risk,
        mood,
        summary,
        details,
        tags: type === "session"
          ? ["chat", "mood"]
          : (type === "incident" ? ["alert", "safety"] : ["note"])
      };
    };

    const seeded = [
      mk(0, "session", "medium", "anxious",
        "Child reported anxiety about school. Practiced breathing exercise and planning steps.",
        "Session summary:\n- Trigger: upcoming school presentation\n- Intervention: breathing (4-2-6), grounding\n- Plan: talk to teacher, prepare notes, sleep early\n- Supporter follow-up suggested."
      ),
      mk(2, "observation", "low", "stable",
        "Child mood appeared stable in recent check-ins; no high-risk keywords detected.",
        "Observation:\n- Mood stable across recent sessions\n- Positive language and social activity noted\n- Continue monitoring weekly trend."
      ),
      mk(5, "incident", "high", "sad",
        "High-risk keyword detected. Supporter should review conversation and ensure safety actions are taken.",
        "Incident details:\n- Keyword flag: self-harm / suicidal ideation\n- Recommended: immediate adult support, safety protocol\n- Note: This is a demo record; replace with real workflow later."
      )
    ];

    saveRecords(seeded);
  }

  function badgeHTML(type, risk) {
    const typeClass = "badge--" + type;
    const riskClass = "badge--risk-" + risk;
    return `
      <span class="badge ${typeClass}">${esc(typeLabel(type))}</span>
      <span class="badge ${riskClass}">Risk: ${esc(cap(risk))}</span>
    `;
  }

  function renderRecords(list) {
    if (!recordsList) return;

    recordsList.innerHTML = "";
    if (recordsEmpty) recordsEmpty.hidden = list.length !== 0;

    list.forEach(r => {
      const div = document.createElement("div");
      div.className = "recorditem";
      div.setAttribute("data-id", r.id);

      div.innerHTML = `
        <div class="recorditem__top">
          <div class="recorditem__title">${esc(typeLabel(r.type))} • Mood: ${esc(cap(r.mood || "—"))}</div>
          <div class="recorditem__meta">${esc(r.time || "")}</div>
        </div>

        <div class="badges">
          ${badgeHTML(r.type, r.risk)}
          <span class="badge">Tags: ${(r.tags || []).map(esc).join(", ")}</span>
        </div>

        <div class="recorditem__summary">${esc(r.summary || "")}</div>
      `;

      div.addEventListener("click", () => openRecordModal(r.id));
      recordsList.appendChild(div);
    });
  }

  function applyRecordFilters() {
    const q = (recordSearch?.value || "").trim().toLowerCase();
    const type = recordTypeFilter?.value || "all";
    const sort = recordSort?.value || "newest";

    let list = loadRecords();

    list = list.filter(r => {
      const hay = [
        r.summary || "",
        r.details || "",
        r.mood || "",
        (r.tags || []).join(" ")
      ].join(" ").toLowerCase();

      const matchesQ = !q || hay.includes(q);
      const matchesType = (type === "all") || (r.type === type);
      return matchesQ && matchesType;
    });

    if (sort === "newest") list.sort((a, b) => (b.iso || "").localeCompare(a.iso || ""));
    else if (sort === "oldest") list.sort((a, b) => (a.iso || "").localeCompare(b.iso || ""));
    else if (sort === "riskHigh") list.sort((a, b) => riskScore(b.risk) - riskScore(a.risk));
    else if (sort === "riskLow") list.sort((a, b) => riskScore(a.risk) - riskScore(b.risk));

    renderRecords(list);
  }

  function openRecordModal(recordId) {
    if (!recordModal) return;

    const r = loadRecords().find(x => x.id === recordId);
    if (!r) return;

    if (recordModalTitle) recordModalTitle.textContent = `${typeLabel(r.type)} Record`;
    if (recordModalSub) recordModalSub.textContent = `${child.name} (${child.id}) • ${r.time} • Risk: ${cap(r.risk)}`;

    if (recordModalBody) {
      recordModalBody.innerHTML = `
        <div class="kv">
          <div class="kv__row"><span class="kv__k">Type</span><span class="kv__v">${esc(typeLabel(r.type))}</span></div>
          <div class="kv__row"><span class="kv__k">Risk</span><span class="kv__v">${esc(cap(r.risk))}</span></div>
          <div class="kv__row"><span class="kv__k">Mood</span><span class="kv__v">${esc(cap(r.mood || "—"))}</span></div>
          <div class="kv__row"><span class="kv__k">Tags</span><span class="kv__v">${(r.tags || []).map(esc).join(", ")}</span></div>
        </div>

        <div style="margin-top:12px;">
          <div class="muted" style="font-size:12px; font-weight:900; margin-bottom:6px;">Summary</div>
          <div class="snippet">${esc(r.summary || "")}</div>
        </div>

        <div style="margin-top:12px;">
          <div class="muted" style="font-size:12px; font-weight:900; margin-bottom:6px;">Details</div>
          <div class="snippet" style="white-space:pre-wrap;">${esc(r.details || "")}</div>
        </div>
      `;
    }

    recordModal.hidden = false;
  }

  function closeRecordModal() {
    if (recordModal) recordModal.hidden = true;
  }

  // Modal bindings
  recordCloseBtn?.addEventListener("click", closeRecordModal);
  recordModalClose?.addEventListener("click", closeRecordModal);
  recordModal?.addEventListener("click", (e) => {
    if (e.target === recordModal) closeRecordModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && recordModal && !recordModal.hidden) closeRecordModal();
  });

  recordModalOpenNotes?.addEventListener("click", () => {
    setTab("notes", { updateHash: true });
    closeRecordModal();
  });

  // Filter bindings
  recordSearch?.addEventListener("input", applyRecordFilters);
  recordTypeFilter?.addEventListener("change", applyRecordFilters);
  recordSort?.addEventListener("change", applyRecordFilters);

  recordResetBtn?.addEventListener("click", () => {
    if (recordSearch) recordSearch.value = "";
    if (recordTypeFilter) recordTypeFilter.value = "all";
    if (recordSort) recordSort.value = "newest";
    applyRecordFilters();
  });

  // Init records
  if (recordsList) {
    seedRecordsIfEmpty();
    applyRecordFilters();
  }

})();
