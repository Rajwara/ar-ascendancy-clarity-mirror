/* Small helpers only; every page works from the server. Nothing is stored in the browser. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* Show password: hidden again before sending, so the browser never keeps it as ordinary text */
  $$(".cmx-pw-show").forEach((b) => {
    const input = document.getElementById(b.getAttribute("aria-controls"));
    const show = b.textContent;
    const set = (on) => {
      input.type = on ? "text" : "password";
      b.textContent = on ? b.dataset.hide : show;
    };
    input.autocapitalize = "none";
    input.spellcheck = false;
    b.hidden = false;
    b.addEventListener("click", () => set(input.type === "password"));
    input.form.addEventListener("submit", () => set(false));
    addEventListener("pagehide", () => set(false));
  });

  /* Lists: filter chips and search together */
  $$("[data-list]").forEach((list) => {
    const rows = $$("[data-state]", list);
    const none = $("[data-none]", list);
    let filter = "all";
    let hits = null; // ids found by the server, null = no search
    let words = "";
    const draw = () => {
      let n = 0;
      rows.forEach((r) => {
        const ok = (filter === "all" || r.dataset.state.split(" ").includes(filter)) && (!hits || hits.has(r.dataset.id)) && (!words || (r.dataset.text ?? "").includes(words));
        r.hidden = !ok;
        if (ok) n++;
      });
      if (none && rows.length) none.hidden = n > 0;
    };
    $$("[data-filter]", list).forEach((b) =>
      b.addEventListener("click", () => {
        filter = b.dataset.filter;
        $$("[data-filter]", list).forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
        draw();
      }),
    );
    const input = $("[data-search]", list);
    if (!input) return;
    if (input.dataset.search === "here") {
      input.addEventListener("input", () => { words = input.value.trim().toLowerCase(); draw(); });
      return;
    }
    /* The texts are encrypted, so the server decrypts and searches. Sent as POST: words never appear in an address or log. */
    const form = input.closest("form");
    let timer, run = 0;
    form.addEventListener("submit", (e) => e.preventDefault());
    input.addEventListener("input", () => {
      clearTimeout(timer);
      const mine = ++run;
      timer = setTimeout(async () => {
        const q = input.value.trim();
        if (!q) { hits = null; return draw(); }
        const body = new URLSearchParams({ csrf: form.elements.csrf.value, q });
        const res = await fetch(form.action, { method: "POST", body, headers: { "X-Requested-With": "fetch" } }).catch(() => null);
        if (res?.status === 401) return location.reload();
        if (!res?.ok || mine !== run) return;
        hits = new Set((await res.json()).map(String));
        draw();
      }, 250);
    });
  });

  /* Writing: sent in the background, so the text stays on the page if anything goes wrong */
  let unsent = false;
  $$(".cmx-composer").forEach((form) => {
    const area = $("textarea", form);
    const button = $("button", form);
    const err = $(".cmx-err", form);
    const sync = () => { button.disabled = !area.value.trim(); };
    sync();
    area.addEventListener("input", () => { sync(); unsent = $$(".cmx-composer textarea").some((a) => a.value.trim()); });
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (button.disabled) return;
      button.disabled = true;
      err.hidden = true;
      const fallback = document.documentElement.lang === "en" ? "No connection. Your text is still here, please try again." : "Keine Verbindung. Dein Text ist noch hier, bitte versuche es erneut.";
      try {
        const res = await fetch(form.action, { method: "POST", body: new URLSearchParams(new FormData(form)), headers: { "X-Requested-With": "fetch" } });
        const data = await res.json();
        if (data.to) {
          unsent = false;
          area.value = "";
          if (new URL(data.to).pathname === location.pathname) location.reload();
          else location.href = data.to;
          return;
        }
        err.textContent = data.error || fallback;
      } catch {
        err.textContent = fallback;
      }
      err.hidden = false;
      button.disabled = false;
    });
  });
  addEventListener("beforeunload", (e) => { if (unsent) e.preventDefault(); });

  /* While someone is typing the session stays alive; without activity it ends after 30 minutes */
  const csrf = $('input[name="csrf"]');
  const composer = $(".cmx-composer");
  if (csrf && composer) {
    let last = Date.now();
    document.addEventListener("input", () => {
      if (Date.now() - last < 300000) return;
      last = Date.now();
      fetch(composer.action.replace(/do\/[^/]+$/, "do/ping"), { method: "POST", body: new URLSearchParams({ csrf: csrf.value }), headers: { "X-Requested-With": "fetch" } }).catch(() => {});
    });
  }

  $$("form[data-ask]").forEach((f) => f.addEventListener("submit", (e) => { if (!confirm(f.dataset.ask)) e.preventDefault(); }));
  $$(".cmx-toast span").forEach((s) => setTimeout(() => s.remove(), 4200));

  const qr = $("[data-qr]");
  if (qr) {
    const code = qrcode(0, "M");
    code.addData(qr.dataset.qr);
    code.make();
    qr.innerHTML = code.createSvgTag({ cellSize: 4, margin: 12, scalable: true });
  }
  const print = $("[data-print]");
  if (print) {
    print.addEventListener("click", () => window.print());
    addEventListener("load", () => document.fonts.ready.then(() => window.print()));
  }
})();
