// assets/js/sidebar.js
(function () {
  const sidebar = document.getElementById("sidebar");
  const toggle = document.getElementById("sidebarToggle");

  // 1) Sidebar toggle (mobile)
  if (toggle && sidebar) {
    toggle.addEventListener("click", () => {
      sidebar.classList.toggle("is-open");
    });
  }

  // 2) Active link highlight (fallback for old HTML pages)
  const current = (location.pathname.split("/").pop() || "dashboard.html").toLowerCase();
  document.querySelectorAll(".navlink").forEach((a) => {
    const href = (a.getAttribute("href") || "").toLowerCase();
    // 如果 PHP 已經加上了 active，就不要再重複加
    if (href === current && !a.classList.contains("navlink--active")) {
      a.classList.add("is-active");
    }
  });

  // 3) Close sidebar when clicking outside (mobile)
  document.addEventListener("click", (e) => {
    if (!sidebar) return;
    const isMobile = window.matchMedia("(max-width: 760px)").matches;
    if (!isMobile) return;

    const clickedToggle = toggle && toggle.contains(e.target);
    const clickedSidebar = sidebar.contains(e.target);
    if (!clickedToggle && !clickedSidebar) sidebar.classList.remove("is-open");
  });

  // 4) Avatar fallback: if image missing/broken, swap to a safe default
  document.querySelectorAll("#sidebar .userchip__avatar").forEach((img) => {
    img.addEventListener("error", () => {
      img.src = "assets/images/avatar.png";
    });
  });
})();