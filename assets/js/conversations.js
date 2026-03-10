(function () {
  const params = new URLSearchParams(location.search);
  const initialId = (params.get("id") || "CH001").toUpperCase();

  const childSearch = document.getElementById("childSearch");
  const childSelect = document.getElementById("childSelect");
  const childList = document.getElementById("childList");

  const convTitle = document.getElementById("convTitle");
  const convSubtitle = document.getElementById("convSubtitle");
  const convThread = document.getElementById("convThread");

  const msgSearch = document.getElementById("msgSearch");
  const openProfileBtn = document.getElementById("openProfileBtn");
  const convPill = document.getElementById("convPill");

  if (!childList || !childSelect || !convThread) return;

  // Dummy data
  const children = [
    { id: "CH001", name: "Alex Wong", age: 10, mood: "Stable", risk: "Low" },
    { id: "CH002", name: "Mia Chan", age: 12, mood: "Anxious", risk: "Medium" },
    { id: "CH003", name: "Ryan Lee", age: 11, mood: "Sad", risk: "High" },
    { id: "CH004", name: "Sophie Lam", age: 9, mood: "Stable", risk: "Low" },
    { id: "CH005", name: "Jayden Ho", age: 13, mood: "Angry", risk: "Medium" }
  ];

  const threads = {
    CH001: [
      { from: "Child", time: "09:05", text: "I felt okay today. I played with my friend." },
      { from: "Bot", time: "09:05", text: "That sounds nice. What was the best part of playing together?" },
      { from: "Child", time: "09:06", text: "We built a big tower. It fell but we laughed." },
      { from: "Bot", time: "09:06", text: "Laughing together is great. Want to save this moment as a happy memory?" }
    ],
    CH002: [
      { from: "Child", time: "08:10", text: "I feel nervous and my heart is fast." },
      { from: "Bot", time: "08:10", text: "I’m here with you. Let’s try slow breathing: in 4, hold 2, out 6." },
      { from: "Child", time: "08:12", text: "I still feel anxious about school." },
      { from: "Bot", time: "08:12", text: "What part of school is worrying you most? We can make a small plan." }
    ],
    CH003: [
      { from: "Child", time: "21:40", text: "I don’t want to live. I feel hopeless." },
      { from: "Bot", time: "21:40", text: "I’m really sorry you’re feeling this way. You deserve support right now. Can you tell a trusted adult nearby?" },
      { from: "Child", time: "21:41", text: "I don’t know. I want to hurt myself." },
      { from: "Bot", time: "21:41", text: "Your safety matters. Please reach out to a trusted adult immediately. If you are in danger, call local emergency services." }
    ],
    CH004: [
      { from: "Child", time: "18:15", text: "I was a little sad because I missed my mom." },
      { from: "Bot", time: "18:15", text: "Missing someone can feel heavy. Would you like to write a short message to her?" },
      { from: "Child", time: "18:16", text: "Yes. I want to tell her I love her." },
      { from: "Bot", time: "18:16", text: "That’s a lovely idea. What would you like to say first?" }
    ],
    CH005: [
      { from: "Child", time: "11:20", text: "I’m angry. Everyone annoyed me today." },
      { from: "Bot", time: "11:20", text: "Anger can be intense. Want to rate it from 1–5 and talk about what happened?" },
      { from: "Child", time: "11:21", text: "It’s a 4. My friend laughed at me." },
      { from: "Bot", time: "11:21", text: "That sounds hurtful. Let’s think of a calm response and a way to feel safe." }
    ]
  };

  // Helpers
  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function highlight(text, q) {
    const safe = esc(text);
    if (!q) return safe;
    const re = new RegExp("(" + q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + ")", "ig");
    return safe.replace(re, '<mark class="hl">$1</mark>');
  }

  let selectedId = initialId;

  function setSelected(id) {
    selectedId = id;

    // Update dropdown
    childSelect.value = id;

    // Update active state in list
    childList.querySelectorAll(".childitem").forEach((el) => {
      el.classList.toggle("is-active", el.getAttribute("data-id") === id);
    });

    // Update header
    const c = children.find(x => x.id === id) || children[0];
    if (convTitle) convTitle.textContent = c.name;
    if (convSubtitle) convSubtitle.textContent = `${c.id} • Age ${c.age} • Mood ${c.mood} • Risk ${c.risk}`;

    // Update pill
    if (convPill) convPill.textContent = "Viewing " + c.id;

    // Render messages (with current search query)
    renderThread();
  }

  function renderChildOptions(list) {
    // Dropdown
    childSelect.innerHTML = "";
    list.forEach((c) => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.id})`;
      childSelect.appendChild(opt);
    });
  }

  function renderChildList(list) {
    childList.innerHTML = "";
    list.forEach((c) => {
      const item = document.createElement("div");
      item.className = "childitem";
      item.setAttribute("data-id", c.id);
      item.tabIndex = 0;
      item.setAttribute("role", "button");
      item.setAttribute("aria-label", "Open conversation for " + c.name);

      item.innerHTML = `
        <div class="childitem__top">
          <div class="childitem__name">${esc(c.name)}</div>
          <div class="muted" style="font-size:12px; font-weight:900;">${esc(c.id)}</div>
        </div>
        <div class="childitem__meta">Mood: ${esc(c.mood)} • Risk: ${esc(c.risk)}</div>
      `;

      const go = () => setSelected(c.id);

      item.addEventListener("click", go);
      item.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          go();
        }
      });

      childList.appendChild(item);
    });
  }

  function renderThread() {
    const q = (msgSearch?.value || "").trim();
    const msgs = threads[selectedId] || [];

    convThread.innerHTML = "";

    // Optional: if query exists, show only matching messages (still keep context readable)
    const filtered = q
      ? msgs.filter(m => m.text.toLowerCase().includes(q.toLowerCase()))
      : msgs;

    if (filtered.length === 0) {
      const div = document.createElement("div");
      div.className = "empty";
      div.textContent = q ? "No messages matched your search." : "No messages available.";
      convThread.appendChild(div);
      return;
    }

    filtered.forEach((m) => {
      const wrap = document.createElement("div");
      wrap.className = "msg " + (m.from === "Child" ? "msg--child" : "msg--bot");
      wrap.innerHTML = `
        <div class="msg__meta">${esc(m.from)} • ${esc(m.time)}</div>
        <p class="msg__text">${highlight(m.text, q)}</p>
      `;
      convThread.appendChild(wrap);
    });

    // Auto-scroll to bottom for chat-like feel
    convThread.scrollTop = convThread.scrollHeight;
  }

  function applyChildSearch() {
    const q = (childSearch?.value || "").trim().toLowerCase();
    const filtered = children.filter((c) => {
      if (!q) return true;
      return c.name.toLowerCase().includes(q) || c.id.toLowerCase().includes(q);
    });

    renderChildOptions(filtered);
    renderChildList(filtered);

    // If current selected is filtered out, select the first available
    if (!filtered.some(c => c.id === selectedId)) {
      setSelected(filtered[0]?.id || children[0].id);
    } else {
      setSelected(selectedId);
    }
  }

  // Events
  childSearch?.addEventListener("input", applyChildSearch);

  childSelect.addEventListener("change", () => {
    setSelected(childSelect.value);
  });

  msgSearch?.addEventListener("input", renderThread);

  openProfileBtn?.addEventListener("click", () => {
    location.href = "child-detail.html?id=" + encodeURIComponent(selectedId);
  });

  // Initial render
  renderChildOptions(children);
  renderChildList(children);
  // Ensure selected id exists
  if (!children.some(c => c.id === selectedId)) selectedId = children[0].id;
  setSelected(selectedId);
})();
