(function () {
  const noteChild = document.getElementById("noteChild");
  const noteCategory = document.getElementById("noteCategory");
  const noteTextArea = document.getElementById("noteTextArea");
  const saveBtn = document.getElementById("saveNote");
  const clearBtn = document.getElementById("clearNote");

  const searchNotes = document.getElementById("searchNotes");
  const filterChild = document.getElementById("filterChild");
  const filterCategory = document.getElementById("filterCategory");
  const resetBtn = document.getElementById("resetNotes");

  const list = document.getElementById("notesList");
  const empty = document.getElementById("notesEmpty");
  const pill = document.getElementById("notesPill");

  if (!list || !noteChild || !filterChild) return;

  // Same dummy children set used across pages (can be moved to data.js later)
  const children = [
    { id: "CH001", name: "Alex Wong" },
    { id: "CH002", name: "Mia Chan" },
    { id: "CH003", name: "Ryan Lee" },
    { id: "CH004", name: "Sophie Lam" },
    { id: "CH005", name: "Jayden Ho" },
    { id: "CH006", name: "Emma Ng" }
  ];

  function esc(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  // --- Storage model ---
  // We support both:
  // 1) new global storage "all_notes_v1" (this page writes here)
  // 2) existing per-child storage "notes_CH001" created by child-detail.js
  const GLOBAL_KEY = "all_notes_v1";

  function loadGlobalNotes() {
    try { return JSON.parse(localStorage.getItem(GLOBAL_KEY) || "[]"); }
    catch { return []; }
  }
  function saveGlobalNotes(notes) {
    localStorage.setItem(GLOBAL_KEY, JSON.stringify(notes));
  }

  function loadPerChildNotes(childId) {
    const key = "notes_" + childId;
    try { return JSON.parse(localStorage.getItem(key) || "[]"); }
    catch { return []; }
  }

  // Merge notes from global + per-child storage into one list
  function loadAllNotesMerged() {
    const global = loadGlobalNotes().map(n => ({ ...n, source: "global" }));

    const perChild = children.flatMap(c => {
      const arr = loadPerChildNotes(c.id);
      // child-detail.js stores {author,time,text}
      return arr.map(n => ({
        id: "pc_" + c.id + "_" + n.time,   // derived id
        childId: c.id,
        category: "observation",          // default category for legacy notes
        author: n.author || "Supporter",
        time: n.time,
        text: n.text,
        source: "perchild"
      }));
    });

    // If a note exists in both (unlikely), keep both—this is a demo.
    const merged = [...global, ...perChild];

    // Sort newest first (best-effort; time is a string in demo)
    // We store ISO time for new notes so they sort well.
    merged.sort((a, b) => (b.iso || "").localeCompare(a.iso || ""));
    return merged;
  }

  // Populate selects
  function fillChildSelects() {
    noteChild.innerHTML = "";
    children.forEach(c => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.id})`;
      noteChild.appendChild(opt);
    });

    // filter child select
    const current = filterChild.value || "all";
    // Keep the "All" option already in HTML, then append
    // Clear existing child options except the first ("all")
    filterChild.querySelectorAll("option:not([value='all'])").forEach(o => o.remove());
    children.forEach(c => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = `${c.name} (${c.id})`;
      filterChild.appendChild(opt);
    });
    filterChild.value = current;
  }

  function tagClass(cat) {
    if (cat === "action") return "tag tag--action";
    if (cat === "followup") return "tag tag--followup";
    return "tag tag--observation";
  }

  function catLabel(cat) {
    if (cat === "action") return "Action Plan";
    if (cat === "followup") return "Follow-up";
    return "Observation";
  }

  function childNameOf(id) {
    return children.find(c => c.id === id)?.name || id;
  }

  // Render
  function renderNotes() {
    const q = (searchNotes?.value || "").trim().toLowerCase();
    const child = filterChild?.value || "all";
    const cat = filterCategory?.value || "all";

    const all = loadAllNotesMerged();

    const filtered = all.filter(n => {
      const matchesSearch = !q || (n.text || "").toLowerCase().includes(q);
      const matchesChild = (child === "all") || n.childId === child;
      const matchesCat = (cat === "all") || (n.category === cat);
      return matchesSearch && matchesChild && matchesCat;
    });

    if (pill) pill.textContent = filtered.length + " notes";
    list.innerHTML = "";
    if (empty) empty.hidden = filtered.length !== 0;

    filtered.forEach(n => {
      const div = document.createElement("div");
      div.className = "noteitem";
      div.setAttribute("data-id", n.id || "");
      div.setAttribute("data-child", n.childId);

      div.innerHTML = `
        <div class="noteitem__top">
          <div class="noteitem__title">${esc(childNameOf(n.childId))} <span class="muted" style="font-weight:900;">(${esc(n.childId)})</span></div>
          <div class="noteitem__meta">${esc(n.time || "")}</div>
        </div>

        <div class="noteitem__text">${esc(n.text || "")}</div>

        <div class="noteitem__bottom">
          <span class="${tagClass(n.category)}">${esc(catLabel(n.category))}</span>
          ${n.source === "global" ? `<button class="note-del" data-del="${esc(n.id)}" type="button">Delete</button>` : `<span class="muted" style="font-size:12px;">(from child profile)</span>`}
        </div>
      `;

      // Clicking the note opens the child profile (except clicking delete button)
      div.addEventListener("click", (e) => {
        const del = e.target && e.target.closest && e.target.closest("[data-del]");
        if (del) return;
        location.href = "child-detail.html?id=" + encodeURIComponent(n.childId) + "#notes";
      });

      list.appendChild(div);
    });

    // Delete only for notes created on this page (global storage)
    list.querySelectorAll("[data-del]").forEach(btn => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const id = btn.getAttribute("data-del");
        const notes = loadGlobalNotes();
        const next = notes.filter(n => n.id !== id);
        saveGlobalNotes(next);
        renderNotes();
      });
    });
  }

  // Save note (writes to global store)
  function saveNote() {
    const childId = noteChild.value;
    const category = noteCategory.value;
    const text = (noteTextArea.value || "").trim();
    if (!text) return;

    const now = new Date();
    const note = {
      id: "n_" + now.getTime(),
      childId,
      category,
      author: "Supporter",
      time: now.toLocaleString(),
      iso: now.toISOString(),
      text: text.replace(/</g, "&lt;").replace(/>/g, "&gt;"),
      source: "global"
    };

    const notes = loadGlobalNotes();
    notes.push(note);
    saveGlobalNotes(notes);

    noteTextArea.value = "";
    renderNotes();
  }

  // Events
  saveBtn?.addEventListener("click", saveNote);
  clearBtn?.addEventListener("click", () => { noteTextArea.value = ""; });

  searchNotes?.addEventListener("input", renderNotes);
  filterChild?.addEventListener("change", renderNotes);
  filterCategory?.addEventListener("change", renderNotes);

  resetBtn?.addEventListener("click", () => {
    if (searchNotes) searchNotes.value = "";
    if (filterChild) filterChild.value = "all";
    if (filterCategory) filterCategory.value = "all";
    renderNotes();
  });

  // Init
  fillChildSelects();
  renderNotes();
})();
