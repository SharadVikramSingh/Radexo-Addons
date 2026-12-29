(() => {
  "use strict";

  const config = window.rex && window.rex.image_view;
  if (!config) return;
  const root = document.documentElement;
  const modes = ["normal", "small", "hide"];
  const key = "rex_image_view";

  // the choice of this browser wins over the start value from the settings
  const read = () => {
    try {
      const saved = localStorage.getItem(key);
      return modes.includes(saved) ? saved : config.mode;
    } catch {
      return config.mode;
    }
  };
  const save = (mode) => {
    try {
      localStorage.setItem(key, mode);
    } catch { /* private mode: works until the page is reloaded */ }
  };
  const active = () => {
    const page = new URLSearchParams(location.search).get("page") || window.rex.page || "";
    const area = page.startsWith("content") ? "content" : page.startsWith("mediapool") ? "mediapool" : "other";
    return config.areas.includes(area);
  };

  let mode = read();
  let box;
  const show = () => {
    const on = active();
    root.dataset.imageView = on ? mode : "normal";
    if (!box) return;
    box.hidden = !on || !document.querySelector(".rex-page-main :is(img, video, svg)");
    box.querySelectorAll("button").forEach((button) => button.setAttribute("aria-pressed", String(button.value === mode)));
  };

  // before the page is drawn, so large pictures do not flash up
  root.style.setProperty("--image-view-size", config.size + "px");
  show();

  document.addEventListener("DOMContentLoaded", () => {
    box = document.createElement("div");
    box.className = "image-view-switch";
    box.setAttribute("role", "group");
    box.setAttribute("aria-label", config.texts.label);
    const icon = document.createElement("i");
    icon.className = "rex-icon fa-picture-o";
    icon.setAttribute("aria-hidden", "true");
    box.append(icon);
    modes.forEach((name) => {
      const button = document.createElement("button");
      button.type = "button";
      button.value = name;
      button.textContent = config.texts[name];
      button.addEventListener("click", () => {
        mode = name;
        save(name);
        show();
      });
      box.append(button);
    });
    document.body.append(box);
    show();
    // pages that REDAXO loads without a full reload
    if (window.jQuery) window.jQuery(document).on("rex:ready pjax:end", show);
  });
})();
