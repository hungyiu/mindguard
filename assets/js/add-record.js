(function () {
  const params = new URLSearchParams(location.search);
  const childId = params.get("childId");

  if (!childId) {
    alert("Missing child ID");
    location.href = "children.html";
    return;
  }

  const childLabel = document.getElementById("childLabel");
  const form = document.getElementById("recordForm");

  // Demo children (same IDs as other pages)
  const children = [
    { id: "CH001", name: "Alex Wong" },
    { id: "CH002", name: "Mia Chan" },
    { id: "CH003", name: "Ryan Lee" },
    { id: "CH004", name: "Sophia Tan" }
  ];

  const child = children.find(c => c.id === childId);
  if (child && childLabel) {
    childLabel.textContent = `Child: ${child.name} (${child.id})`;
  }

  const STORAGE_KEY = "records_" + childId;

  function loadRecords() {
    try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || "[]"); }
    catch { return []; }
  }

  function saveRecords(list) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
  }

  form.addEventListener("submit", (e) => {
    e.preventDefault();

    const record = {
      id: "R_" + childId + "_" + Date.now(),
      type: document.getElementById("recordType").value,
      risk: document.getElementById("recordRisk").value,
      mood: document.getElementById("recordMood").value,
      summary: document.getElementById("recordSummary").value.trim(),
      details: document.getElementById("recordDetails").value.trim(),
      iso: new Date().toISOString(),
      time: new Date().toLocaleString(),
      tags: []
    };

    const records = loadRecords();
    records.push(record);
    saveRecords(records);

    // Go back to child detail → Records tab
    location.href = `child-detail.html?id=${encodeURIComponent(childId)}#records`;
  });

  document.getElementById("cancelBtn").addEventListener("click", () => {
    history.back();
  });
})();
