(function () {
  // Dummy data for static frontend demo
  const children = [
    { id: "CH001", name: "Alex Wong", age: 10, mood: "Stable", moodKey: "stable", risk: "Low", riskKey: "low", lastCheckIn: "Today 09:20" },
    { id: "CH002", name: "Mia Chan", age: 12, mood: "Anxious", moodKey: "anxious", risk: "Medium", riskKey: "medium", lastCheckIn: "Today 08:05" },
    { id: "CH003", name: "Ryan Lee", age: 11, mood: "Sad", moodKey: "sad", risk: "High", riskKey: "high", lastCheckIn: "Yesterday 21:40" },
    { id: "CH004", name: "Sophie Lam", age: 9, mood: "Stable", moodKey: "stable", risk: "Low", riskKey: "low", lastCheckIn: "Yesterday 18:10" },
    { id: "CH005", name: "Jayden Ho", age: 13, mood: "Angry", moodKey: "angry", risk: "Medium", riskKey: "medium", lastCheckIn: "Today 11:55" },
    { id: "CH006", name: "Emma Ng", age: 10, mood: "Anxious", moodKey: "anxious", risk: "Low", riskKey: "low", lastCheckIn: "Today 10:30" }
  ];

  const grid = document.getElementById("childrenGrid");
  const empty = document.getElementById("emptyState");
  const pill = document.getElementById("childCountPill");
  const searchInput = document.getElementById("searchInput");
  const riskFilter = document.getElementById("riskFilter");
  const moodFilter = document.getElementById("moodFilter");
  const resetBtn = document.getElementById("resetBtn");

  if (!grid) return; // safety: page not loaded / ids missing

  function badgeClass(type, key) {
    return type + "-badge " + type + "-badge--" + key;
  }

  function render(list) {
    grid.innerHTML = "";
    if (pill) pill.textContent = list.length + " children";
    if (empty) empty.hidden = list.length !== 0;

    list.forEach((c) => {
      const card = document.createElement("article");
      card.className = "childcard";
      card.tabIndex = 0;
      card.setAttribute("role", "button");
      card.setAttribute("aria-label", "Open child detail for " + c.name);

      card.innerHTML = `
        <div class="childcard__top">
          <div class="childcard__who">
            <div class="childcard__name">${c.name}</div>
            <div class="childcard__meta">
              <span class="muted">${c.id}</span>
              <span class="dot">•</span>
              <span class="muted">Age ${c.age}</span>
            </div>
          </div>
          <div class="childcard__chev" aria-hidden="true">›</div>
        </div>

        <div class="childcard__row">
          <div class="chip ${badgeClass("mood", c.moodKey)}">Mood: ${c.mood}</div>
          <div class="chip ${badgeClass("risk", c.riskKey)}">Risk: ${c.risk}</div>
        </div>

        <div class="childcard__bottom">
          <span class="muted">Last check-in:</span>
          <strong>${c.lastCheckIn}</strong>
        </div>
      `;

      function go() {
        location.href = "child-detail.html?id=" + encodeURIComponent(c.id);
      }

      card.addEventListener("click", go);
      card.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          go();
        }
      });

      grid.appendChild(card);
    });
  }

  function applyFilters() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    const risk = riskFilter?.value || "all";
    const mood = moodFilter?.value || "all";

    const filtered = children.filter((c) => {
      const matchesSearch =
        !q ||
        c.name.toLowerCase().includes(q) ||
        c.id.toLowerCase().includes(q);

      const matchesRisk = (risk === "all") || (c.riskKey === risk);
      const matchesMood = (mood === "all") || (c.moodKey === mood);

      return matchesSearch && matchesRisk && matchesMood;
    });

    render(filtered);
  }

  // Events
  searchInput?.addEventListener("input", applyFilters);
  riskFilter?.addEventListener("change", applyFilters);
  moodFilter?.addEventListener("change", applyFilters);

  resetBtn?.addEventListener("click", () => {
    if (searchInput) searchInput.value = "";
    if (riskFilter) riskFilter.value = "all";
    if (moodFilter) moodFilter.value = "all";
    applyFilters();
  });

  // Initial render
  render(children);
})();
