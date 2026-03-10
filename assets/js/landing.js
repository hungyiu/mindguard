// assets/js/landing.js
(function () {
  const menuBtn = document.getElementById("menuBtn");
  const mnav = document.getElementById("mnav");

  if (menuBtn && mnav) {
    menuBtn.addEventListener("click", () => {
      const open = mnav.hidden === false;
      mnav.hidden = open;
      menuBtn.setAttribute("aria-expanded", String(!open));
    });

    // Close mobile nav when clicking a link
    mnav.querySelectorAll("a").forEach(a => {
      a.addEventListener("click", () => {
        mnav.hidden = true;
        menuBtn.setAttribute("aria-expanded", "false");
      });
    });
  }

  // Smooth scroll for anchors
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener("click", (e) => {
      const id = a.getAttribute("href");
      if (!id || id === "#") return;
      const el = document.querySelector(id);
      if (!el) return;
      e.preventDefault();
      el.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  });

  // Active pill highlight on scroll (desktop nav)
  const links = Array.from(document.querySelectorAll(".pillnav__link"));
  const sections = links
    .map(l => document.querySelector(l.getAttribute("href")))
    .filter(Boolean);

  function onScroll() {
    const y = window.scrollY + 120;
    let active = 0;
    sections.forEach((sec, i) => {
      if (sec.offsetTop <= y) active = i;
    });
    links.forEach((l, i) => l.classList.toggle("is-active", i === active));
  }

  if (links.length) {
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }
})();
