(() => {
  "use strict";

  const make = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    if (tag === "button") element.type = "button";
    return element;
  };
  const plain = (text) => text.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

  // reads the normal list, so rights and position of the new slice stay exactly as REDAXO made them
  const readList = (menu, data) => [...menu.querySelectorAll("li > a[href]")].map((link) => {
    const id = new URL(link.href, location.href).searchParams.get("module_id");
    const name = link.textContent.trim();
    return { name, number: "", title: name, text: "", group: "other", image: "", color: "", hidden: false, ...(data.sections[id] || {}), link };
  }).filter((section) => !section.hidden);

  const open = (menu, data, opener) => {
    const sections = readList(menu, data);
    const order = Object.keys(data.groups);
    sections.sort((a, b) => order.indexOf(a.group) - order.indexOf(b.group));

    const dialog = make("dialog", "sp-dialog sp-box");
    dialog.style.cssText = data.style;
    ["image", "text", "number", "search", "groups"].forEach((part) => dialog.classList.toggle("sp-no-" + part, !data.show[part]));

    const head = make("div", "sp-head");
    const title = make("div", "sp-title");
    const heading = make("b", "", data.texts.heading);
    heading.id = "sp-heading";
    dialog.setAttribute("aria-labelledby", heading.id);
    title.append(heading, make("span", "", data.texts.intro));
    const search = make("input", "sp-search");
    search.type = "search";
    search.placeholder = data.texts.search;
    search.setAttribute("aria-label", data.texts.search);
    const close = make("button", "sp-close", "×");
    close.setAttribute("aria-label", data.texts.close);
    close.addEventListener("click", () => dialog.close());
    head.append(title, search, close);

    const nav = make("div", "sp-groups");
    const main = make("div", "sp-main");
    const grid = make("div", "sp-grid");
    const empty = make("p", "sp-empty", data.texts.empty);
    empty.setAttribute("role", "status");
    empty.hidden = true;
    main.append(grid, empty);
    const body = make("div", "sp-body");
    body.append(nav, main);
    dialog.append(head, body);

    const cards = sections.map((section) => {
      const card = make("button", "sp-card");
      if (section.color) card.style.setProperty("--sp-accent", section.color);
      const image = make("span", "sp-image");
      if (section.image) {
        const picture = make("img");
        picture.src = section.image;
        picture.alt = "";
        picture.loading = "lazy";
        image.append(picture);
      } else {
        image.textContent = section.title.slice(0, 1);
        image.setAttribute("aria-hidden", "true");
      }
      const copy = make("span", "sp-copy");
      const name = make("span", "sp-name");
      if (section.number) name.append(make("span", "sp-number", section.number));
      name.append(make("span", "", section.title));
      copy.append(name);
      if (section.text) copy.append(make("span", "sp-text", section.text));
      card.append(image, copy);
      card.addEventListener("click", () => {
        dialog.close();
        section.link.click();
      });
      grid.append(card);
      return { card, group: section.group, words: plain([section.number, section.title, section.name, section.text, data.groups[section.group]].join(" ")) };
    });

    let group = "";
    const filter = () => {
      const words = plain(search.value).split(/\s+/).filter(Boolean);
      let count = 0;
      cards.forEach((item) => {
        const fits = (!group || item.group === group) && words.every((word) => item.words.includes(word));
        item.card.hidden = !fits;
        item.card.style.display = fits ? "" : "none";
        count += fits ? 1 : 0;
      });
      empty.hidden = count > 0;
    };
    [["", data.texts.all], ...Object.entries(data.groups)].forEach(([key, label]) => {
      const count = key ? cards.filter((item) => item.group === key).length : cards.length;
      if (!count) return;
      const button = make("button", "sp-group" + (key ? "" : " is-active"));
      button.setAttribute("aria-pressed", String(!key));
      button.append(make("span", "", label), make("span", "", count));
      button.addEventListener("click", () => {
        group = key;
        nav.querySelectorAll("button").forEach((other) => {
          other.classList.toggle("is-active", other === button);
          other.setAttribute("aria-pressed", String(other === button));
        });
        main.scrollTop = 0;
        filter();
      });
      nav.append(button);
    });
    search.addEventListener("input", () => {
      // a search always looks through all groups
      if (group) nav.querySelector("button").click();
      filter();
    });
    search.addEventListener("keydown", (event) => {
      if (event.key !== "Enter") return;
      event.preventDefault();
      const found = cards.filter((item) => !item.card.hidden);
      if (found.length === 1) found[0].card.click();
    });

    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener("close", () => {
      dialog.remove();
      document.documentElement.style.overflow = "";
      if (opener.isConnected) opener.focus({ preventScroll: true });
    });
    document.body.append(dialog);
    document.documentElement.style.overflow = "hidden";
    dialog.showModal();
    if (data.show.search && matchMedia("(hover: hover)").matches) search.focus();
  };

  // before Bootstrap opens the normal list; without data the normal list opens as usual
  document.addEventListener("click", (event) => {
    const opener = event.target.closest?.(".rex-slice-select .dropdown-toggle");
    const menu = opener?.parentElement.querySelector(".dropdown-menu");
    const source = document.querySelector(".js-section-picker");
    if (!menu || !source || !menu.querySelector("a[href*='module_id=']")) return;
    try {
      open(menu, JSON.parse(source.dataset.picker), opener);
      event.preventDefault();
      event.stopPropagation();
    } catch (error) {
      console.error("section_picker:", error);
    }
  }, true);

  // settings: colour field and text field stay in step, the sample follows
  document.addEventListener("input", (event) => {
    const input = event.target;
    const pair = input.closest?.(".sp-color");
    if (pair) {
      const [picker, field] = pair.querySelectorAll("input");
      if (input === picker) field.value = picker.value;
      else if (/^#[0-9a-f]{6}$/i.test(field.value)) picker.value = field.value;
    }
    const form = input.closest?.(".sp-design");
    if (!form) return;
    const sample = form.querySelector(".sp-sample");
    const name = ((pair ? pair.querySelector("[name]") : input).name.match(/^design\[(\w+)\]$/) || [])[1];
    if (!name) return;
    const text = sample.querySelector("[data-sp-sample='" + name + "']");
    if (pair) sample.style.setProperty("--sp-" + name.replace(/_/g, "-"), pair.querySelector("input").value);
    else if (name.startsWith("show_")) sample.classList.toggle("sp-no-" + name.slice(5), !input.checked);
    else if (name === "radius") sample.style.setProperty("--sp-radius", input.value + "px");
    else if (["columns", "ratio", "fit"].includes(name)) sample.style.setProperty("--sp-" + name, input.value);
    else if (text) text.textContent = input.value || input.placeholder;
  });
})();
