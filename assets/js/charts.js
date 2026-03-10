function renderBarPlaceholder(el, values) {
  if (!el) return;
  const max = Math.max(...values, 1);

  el.innerHTML = "";
  const wrap = document.createElement("div");
  wrap.style.display = "flex";
  wrap.style.gap = "10px";
  wrap.style.alignItems = "flex-end";
  wrap.style.height = "100%";
  wrap.style.padding = "12px";

  values.forEach((v) => {
    const bar = document.createElement("div");
    bar.style.flex = "1";
    bar.style.height = Math.round((v / max) * 100) + "%";
    bar.style.borderRadius = "10px";
    bar.style.border = "1px solid #e5e7eb";
    bar.style.background = "#ffffff";
    wrap.appendChild(bar);
  });

  el.appendChild(wrap);
}
