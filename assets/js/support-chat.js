// assets/js/support-chat.js
(function () {
  "use strict";

  // -------- Storage model (backend-ready later) --------
  const THREAD_KEY = "support_inbox_threads_v1";
  const MSG_KEY = (id) => "support_inbox_msgs_" + id;

  // -------- Current user (from login.js) --------
  function getCurrentUser() {
    try {
      return JSON.parse(localStorage.getItem("currentUser") || "null") || {
        role: "therapist",
        name: "Therapist",
        email: ""
      };
    } catch {
      return { role: "therapist", name: "Therapist", email: "" };
    }
  }
  const me = getCurrentUser();

  // -------- Demo children (align with other pages) --------
  const children = [
    { id: "CH001", name: "Alex Wong" },
    { id: "CH002", name: "Mia Chan" },
    { id: "CH003", name: "Ryan Lee" },
    { id: "CH004", name: "Sophie Lam" }
  ];

  // -------- DOM refs --------
  const scPill = document.getElementById("scPill");
  const scUserName = document.getElementById("scUserName");
  const scUserRole = document.getElementById("scUserRole");

  const filterBtns = Array.from(document.querySelectorAll("[data-filter]"));
  const threadSearch = document.getElementById("threadSearch");
  const threadList = document.getElementById("threadList");
  const threadEmpty = document.getElementById("threadEmpty");

  const chatTitle = document.getElementById("chatTitle");
  const chatMeta = document.getElementById("chatMeta");
  const chatCount = document.getElementById("chatCount");
  const chatBody = document.getElementById("chatBody");

  const msgInput = document.getElementById("msgInput");
  const sendBtn = document.getElementById("sendBtn");
  const clearBtn = document.getElementById("clearBtn");

  const ctxChild = document.getElementById("ctxChild");
  const ctxChildId = document.getElementById("ctxChildId");
  const ctxSupporter = document.getElementById("ctxSupporter");
  const ctxRisk = document.getElementById("ctxRisk");
  const ctxNextAppt = document.getElementById("ctxNextAppt");

  const openChildBtn = document.getElementById("openChildBtn");
  const openApptBtn = document.getElementById("openApptBtn");
  const openNotesBtn = document.getElementById("openNotesBtn");

  if (scUserName) scUserName.textContent = me.name || "Supporter";
  if (scUserRole) scUserRole.textContent = (me.role || "therapist").toUpperCase();

  // -------- Helpers --------
  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function roleLabel(r) {
    const x = String(r || "").toLowerCase();
    if (x === "parent") return "Parent";
    if (x === "guardian") return "Guardian";
    return "Therapist";
  }

  function loadThreads() {
    try { return JSON.parse(localStorage.getItem(THREAD_KEY) || "[]"); }
    catch { return []; }
  }

  function saveThreads(list) {
    localStorage.setItem(THREAD_KEY, JSON.stringify(list));
  }

  function loadMsgs(threadId) {
    try { return JSON.parse(localStorage.getItem(MSG_KEY(threadId)) || "[]"); }
    catch { return []; }
  }

  function saveMsgs(threadId, msgs) {
    localStorage.setItem(MSG_KEY(threadId), JSON.stringify(msgs));
  }

  function isoNow() { return new Date().toISOString(); }

  function timeLabel(iso) {
    try {
      const d = new Date(iso);
      return d.toLocaleString(undefined, { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" });
    } catch {
      return "";
    }
  }

  function ensureSeed() {
    const threads = loadThreads();
    if (threads.length) return;

    const seeded = [
      {
        id: "TH_CH003",
        supporterRole: "parent",
        supporterName: "Ryan’s Parent",
        childId: "CH003",
        childName: "Ryan Lee",
        risk: "High",
        unread: 2,
        updatedAt: isoNow()
      },
      {
        id: "TH_CH002",
        supporterRole: "guardian",
        supporterName: "Mia’s Guardian",
        childId: "CH002",
        childName: "Mia Chan",
        risk: "Medium",
        unread: 0,
        updatedAt: isoNow()
      }
    ];
    saveThreads(seeded);

    saveMsgs("TH_CH003", [
      { id: "m1", fromRole: "parent", fromName: "Ryan’s Parent", at: isoNow(), text: "Hi, Ryan had a difficult night. Can we talk before school tomorrow?" },
      { id: "m2", fromRole: "parent", fromName: "Ryan’s Parent", at: isoNow(), text: "He mentioned feeling scared and didn’t want to sleep alone." },
      { id: "m3", fromRole: "therapist", fromName: "Therapist", at: isoNow(), text: "Thanks for telling me. Let’s plan a calming routine and we can discuss options for tomorrow." }
    ]);

    saveMsgs("TH_CH002", [
      { id: "m1", fromRole: "guardian", fromName: "Mia’s Guardian", at: isoNow(), text: "Mia seems anxious this week. Should we move the appointment earlier?" },
      { id: "m2", fromRole: "therapist", fromName: "Therapist", at: isoNow(), text: "Yes, we can try an earlier slot. Please propose a day/time and I’ll confirm." }
    ]);
  }

  // Optional: pull next appointment from your appointments storage
  // appointments.js uses key "appointments_v1" :contentReference[oaicite:2]{index=2}
  function nextApptForChild(childId) {
    try {
      const appts = JSON.parse(localStorage.getItem("appointments_v1") || "[]");
      const upcoming = appts
        .filter(a => a.childId === childId && (a.status || "scheduled") === "scheduled")
        .slice()
        .sort((a, b) => (a.date + " " + a.time).localeCompare(b.date + " " + b.time));
      if (!upcoming.length) return "—";
      const a = upcoming[0];
      return `${a.date} ${a.time} (${a.isOnline === "Y" ? "Online" : "Offline"})`;
    } catch {
      return "—";
    }
  }

  // -------- UI state --------
  let activeThreadId = null;
  let activeFilter = "all";

  function setFilter(name) {
    activeFilter = name;
    filterBtns.forEach(b => b.classList.toggle("is-active", b.dataset.filter === name));
    renderThreads();
  }

  function renderThreads() {
    const q = (threadSearch?.value || "").trim().toLowerCase();
    const threads = loadThreads()
      .slice()
      .sort((a, b) => (b.updatedAt || "").localeCompare(a.updatedAt || ""));

    const filtered = threads.filter(t => {
      if (activeFilter === "unread" && !(t.unread > 0)) return false;
      if (!q) return true;
      return (
        (t.supporterName || "").toLowerCase().includes(q) ||
        (t.childName || "").toLowerCase().includes(q) ||
        (t.childId || "").toLowerCase().includes(q)
      );
    });

    if (scPill) scPill.textContent = `${filtered.length} conversations`;

    threadList.innerHTML = "";
    if (threadEmpty) threadEmpty.hidden = filtered.length !== 0;

    filtered.forEach(t => {
      const msgs = loadMsgs(t.id);
      const last = msgs[msgs.length - 1];
      const lastText = last ? (last.text || "") : "No messages yet.";
      const lastTime = last ? timeLabel(last.at) : "";

      const div = document.createElement("div");
      div.className = "thread" + (t.id === activeThreadId ? " is-active" : "");
      div.tabIndex = 0;

      div.innerHTML = `
        <div class="thread__top">
          <div>
            <div class="thread__name">${esc(t.supporterName)} <span class="muted" style="font-size:12px;">(${esc(roleLabel(t.supporterRole))})</span></div>
            <div class="thread__sub">Child: <strong>${esc(t.childName)}</strong> <span class="muted">(${esc(t.childId)})</span></div>
          </div>
          <div style="text-align:right;">
            <div class="thread__time">${esc(lastTime)}</div>
            ${t.unread > 0 ? `<div style="margin-top:6px;"><span class="badge">${t.unread}</span></div>` : ``}
          </div>
        </div>
        <div class="thread__preview">${esc(lastText.slice(0, 72))}${lastText.length > 72 ? "…" : ""}</div>
      `;

      const open = () => openThread(t.id);
      div.addEventListener("click", open);
      div.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") { e.preventDefault(); open(); }
      });

      threadList.appendChild(div);
    });
  }

  function openThread(threadId) {
    activeThreadId = threadId;

    // mark read
    const threads = loadThreads();
    const idx = threads.findIndex(x => x.id === threadId);
    if (idx !== -1) {
      threads[idx].unread = 0;
      saveThreads(threads);
    }

    renderThreads();
    renderChat();
    renderContext();
  }

  function renderChat() {
    if (!activeThreadId) {
      chatTitle.textContent = "Select a conversation";
      chatMeta.textContent = "—";
      chatCount.textContent = "0 messages";
      chatBody.innerHTML = `<div class="empty">No conversation selected.</div>`;
      return;
    }

    const threads = loadThreads();
    const t = threads.find(x => x.id === activeThreadId);
    if (!t) return;

    chatTitle.textContent = `${t.supporterName}`;
    chatMeta.textContent = `${roleLabel(t.supporterRole)} ↔ Therapist • Child: ${t.childName} (${t.childId})`;

    const msgs = loadMsgs(activeThreadId);
    chatCount.textContent = `${msgs.length} messages`;

    chatBody.innerHTML = "";
    if (!msgs.length) {
      chatBody.innerHTML = `<div class="empty">No messages yet.</div>`;
      return;
    }

    msgs.forEach(m => {
      const mine = String(m.fromRole).toLowerCase() === String(me.role).toLowerCase();
      const bubble = document.createElement("div");
      bubble.className = "msg " + (mine ? "msg--me" : "msg--them");
      bubble.innerHTML = `
        <div class="msg__meta">${esc(roleLabel(m.fromRole))} • ${esc(timeLabel(m.at))}</div>
        <p class="msg__text">${esc(m.text || "")}</p>
      `;
      chatBody.appendChild(bubble);
    });

    chatBody.scrollTop = chatBody.scrollHeight;
  }

  function renderContext() {
    if (!activeThreadId) {
      ctxChild.textContent = "—";
      ctxChildId.textContent = "—";
      ctxSupporter.textContent = "—";
      ctxRisk.textContent = "—";
      ctxNextAppt.textContent = "—";
      return;
    }

    const threads = loadThreads();
    const t = threads.find(x => x.id === activeThreadId);
    if (!t) return;

    ctxChild.textContent = t.childName || "—";
    ctxChildId.textContent = t.childId || "—";
    ctxSupporter.textContent = `${t.supporterName} (${roleLabel(t.supporterRole)})`;
    ctxRisk.textContent = t.risk || "—";
    ctxNextAppt.textContent = nextApptForChild(t.childId);
  }

  function sendMessage() {
    if (!activeThreadId) return;

    const text = (msgInput.value || "").trim();
    if (!text) return;

    const msg = {
      id: "m_" + Date.now(),
      fromRole: me.role,
      fromName: me.name,
      at: isoNow(),
      text
    };

    const msgs = loadMsgs(activeThreadId);
    msgs.push(msg);
    saveMsgs(activeThreadId, msgs);

    // update thread timestamp
    const threads = loadThreads();
    const idx = threads.findIndex(x => x.id === activeThreadId);
    if (idx !== -1) {
      threads[idx].updatedAt = isoNow();
      saveThreads(threads);
    }

    msgInput.value = "";
    renderThreads();
    renderChat();
  }

  // -------- Buttons / navigation --------
  openChildBtn?.addEventListener("click", () => {
    if (!activeThreadId) return;
    const t = loadThreads().find(x => x.id === activeThreadId);
    if (!t) return;
    location.href = "child-detail.html?id=" + encodeURIComponent(t.childId);
  });

  openApptBtn?.addEventListener("click", () => location.href = "appointments.html");
  openNotesBtn?.addEventListener("click", () => location.href = "notes.html");

  // -------- Events --------
  filterBtns.forEach(b => b.addEventListener("click", () => setFilter(b.dataset.filter)));
  threadSearch?.addEventListener("input", renderThreads);

  sendBtn?.addEventListener("click", sendMessage);
  clearBtn?.addEventListener("click", () => { msgInput.value = ""; });

  msgInput?.addEventListener("keydown", (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === "Enter") {
      e.preventDefault();
      sendMessage();
    }
  });

  // Cross-tab update (demo)
  window.addEventListener("storage", (e) => {
    if (!e.key) return;
    if (e.key === THREAD_KEY || e.key.startsWith("support_inbox_msgs_")) {
      renderThreads();
      renderChat();
      renderContext();
    }
  });

  // -------- Init --------
  ensureSeed();
  renderThreads();

  // Auto-open first thread
  const first = loadThreads().slice().sort((a, b) => (b.updatedAt || "").localeCompare(a.updatedAt || ""))[0];
  if (first) openThread(first.id);

})();
