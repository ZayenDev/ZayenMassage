<?php header('Content-Type: text/css; charset=utf-8'); header('Cache-Control: public, max-age=300'); ?>
*, *::before, *::after { box-sizing: border-box; }

:root {
  --bg: #07080b;
  --panel: rgba(20, 22, 28, 0.72);
  --stroke: rgba(255, 255, 255, 0.07);
  --stroke-hi: rgba(255, 255, 255, 0.14);
  --text: #f1f3f7;
  --muted: #8b8f9a;
  --dim: #5f6470;
  --accent: #651fff;
  --accent-hi: #8b5cff;
  --green: #34d399;
  --amber: #fbbf24;
  --red: #f87171;
  --blue: #60a5fa;
}

html, body { height: 100%; margin: 0; }

body {
  font-family: Inter, "Segoe UI", system-ui, sans-serif;
  background: var(--bg); color: var(--text);
  -webkit-font-smoothing: antialiased;
}

button, input, textarea, select { font: inherit; color: inherit; }
button { border: 0; background: none; cursor: pointer; }
a { color: inherit; text-decoration: none; }
.hidden { display: none !important; }
.muted { color: var(--muted); }

::-webkit-scrollbar { width: 9px; height: 9px; }
::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 9px; }
::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.2); }
::-webkit-scrollbar-track { background: transparent; }

.backdrop { position: fixed; inset: 0; z-index: 0; overflow: hidden; background: #07080b; }
.orb { position: absolute; border-radius: 50%; filter: blur(120px); opacity: 0.42; }
.orb-a { width: 40vw; height: 40vw; left: -12vw; top: -10vw; background: #4c1d95; }
.orb-b { width: 34vw; height: 34vw; right: -10vw; top: 10vh; background: #1e3a8a; opacity: 0.3; }
.orb-c { width: 28vw; height: 28vw; left: 46vw; bottom: -16vw; background: #6d28d9; opacity: 0.25; }

.glass {
  background: var(--panel);
  border: 1px solid var(--stroke);
  backdrop-filter: blur(30px) saturate(150%);
  -webkit-backdrop-filter: blur(30px) saturate(150%);
  box-shadow: 0 30px 70px rgba(0, 0, 0, 0.5);
}


.gate { position: relative; z-index: 5; min-height: 100vh; display: grid; place-items: center; padding: 20px; }
.gate-card { width: min(400px, 100%); border-radius: 24px; padding: 30px; animation: rise 0.4s cubic-bezier(0.22,1,0.36,1); }
@keyframes rise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

.gate-logo {
  width: 48px; height: 48px; border-radius: 15px; display: grid; place-items: center;
  font-weight: 700; background: linear-gradient(140deg, #7c4dff, #3b82f6);
  box-shadow: 0 12px 28px rgba(101, 31, 255, 0.4); margin-bottom: 16px;
}
.gate-card h1 { margin: 0 0 6px; font-size: 22px; letter-spacing: -0.3px; }
.gate-card p { margin: 0 0 18px; font-size: 13px; line-height: 1.5; }

.field { display: block; margin-bottom: 13px; }
.field > span { display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px; }
.field input, .field select, .field textarea {
  width: 100%; padding: 11px 13px; border-radius: 12px;
  background: rgba(8, 10, 14, 0.62); border: 1px solid var(--stroke); outline: none;
  transition: border-color 0.16s, box-shadow 0.16s;
}
.field input:focus, .field select:focus, .field textarea:focus {
  border-color: rgba(124, 77, 255, 0.6); box-shadow: 0 0 0 3px rgba(101, 31, 255, 0.16);
}
.field input::placeholder, .field textarea::placeholder { color: #565b66; }

.err { color: var(--red); font-size: 12.5px; min-height: 17px; margin-bottom: 8px; }

.cta {
  width: 100%; padding: 12px 18px; border-radius: 12px; font-weight: 600;
  background: linear-gradient(135deg, #6c2ff5, #8c4dff);
  box-shadow: 0 12px 28px rgba(101, 31, 255, 0.3); transition: filter 0.16s;
}
.cta:hover { filter: brightness(1.08); }
.cta:disabled { opacity: 0.5; }

.back { display: block; text-align: center; margin-top: 16px; font-size: 12.5px; color: var(--muted); }
.back:hover { color: var(--text); }


.admin {
  position: relative; z-index: 1;
  display: grid; grid-template-columns: 236px minmax(0, 1fr);
  gap: 12px; height: 100vh; height: 100dvh; padding: 12px;
}

.rail { border-radius: 20px; display: flex; flex-direction: column; overflow: hidden; }
.rail-brand { display: flex; gap: 10px; align-items: center; padding: 15px 14px; border-bottom: 1px solid var(--stroke); }
.rail-mark {
  width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center;
  font-size: 12.5px; font-weight: 700; background: linear-gradient(140deg, #7c4dff, #3b82f6);
}
.rail-brand strong { display: block; font-size: 13.5px; }
.rail-brand small { color: var(--dim); font-size: 10.5px; letter-spacing: 0.4px; text-transform: uppercase; }

.rail-nav { flex: 1; overflow-y: auto; padding: 8px 7px; display: flex; flex-direction: column; gap: 2px; }
.rail-item {
  display: flex; align-items: center; gap: 10px; padding: 9px 11px;
  border-radius: 11px; font-size: 13px; color: var(--muted); transition: 0.15s; text-align: left;
}
.rail-item svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; flex: none; }
.rail-item:hover { color: var(--text); background: rgba(255, 255, 255, 0.05); }
.rail-item.on { color: #fff; background: rgba(101, 31, 255, 0.26); }

.rail-foot { padding: 10px 8px; border-top: 1px solid var(--stroke); display: flex; flex-direction: column; gap: 2px; }
.rail-link { display: block; padding: 8px 11px; border-radius: 10px; font-size: 12px; color: var(--muted); text-align: left; width: 100%; }
.rail-link:hover { color: var(--text); background: rgba(255, 255, 255, 0.05); }

.content { min-width: 0; display: flex; flex-direction: column; min-height: 0; }

.content-top {
  display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
  padding: 4px 4px 14px;
}
.content-top h1 { margin: 0 0 3px; font-size: 22px; letter-spacing: -0.4px; }
.content-top p { margin: 0; font-size: 12.5px; }

.who {
  display: flex; align-items: center; gap: 9px; padding: 7px 10px 7px 12px;
  border-radius: 13px; background: rgba(255, 255, 255, 0.04); border: 1px solid var(--stroke);
  flex: none;
}
.who-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--green); box-shadow: 0 0 9px rgba(52, 211, 153, 0.7); }
.who strong { display: block; font-size: 12.5px; }
.who small { color: var(--muted); font-size: 10.5px; }
.icon-btn { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; color: var(--muted); transition: 0.15s; }
.icon-btn:hover { background: rgba(255, 255, 255, 0.07); color: var(--text); }
.icon-btn svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

.panels { flex: 1; overflow-y: auto; padding-right: 2px; }


.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 14px; }

.stat {
  border-radius: 16px; padding: 14px 15px 13px;
  background: var(--panel); border: 1px solid var(--stroke);
  backdrop-filter: blur(22px); position: relative; overflow: hidden;
}
.stat::after {
  content: ''; position: absolute; right: -26px; top: -26px; width: 80px; height: 80px;
  border-radius: 50%; background: rgba(101, 31, 255, 0.16); filter: blur(18px);
}
.stat small { display: block; font-size: 11px; color: var(--muted); letter-spacing: 0.3px; text-transform: uppercase; }
.stat b { display: block; font-size: 26px; font-weight: 700; letter-spacing: -0.8px; margin-top: 5px; }
.stat i { display: block; font-style: normal; font-size: 11px; color: var(--dim); margin-top: 2px; }
.stat.green b { color: var(--green); }
.stat.amber b { color: var(--amber); }
.stat.blue b { color: var(--blue); }

.card {
  border-radius: 16px; background: var(--panel); border: 1px solid var(--stroke);
  backdrop-filter: blur(22px); margin-bottom: 12px; overflow: hidden;
}
.card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 13px 16px; border-bottom: 1px solid var(--stroke); }
.card-head h2 { margin: 0; font-size: 14px; font-weight: 600; }
.card-head small { color: var(--muted); font-size: 11.5px; }
.card-body { padding: 14px 16px; }
.card-body.flush { padding: 0; }

.chart { display: flex; align-items: flex-end; gap: 8px; height: 132px; padding: 4px 2px 0; }
.bar-wrap { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end; }
.bar { width: 100%; max-width: 40px; border-radius: 7px 7px 3px 3px; background: linear-gradient(180deg, #8b5cff, #4c1d95); min-height: 4px; transition: height 0.4s cubic-bezier(0.22,1,0.36,1); }
.bar-wrap span { font-size: 10px; color: var(--dim); }
.bar-wrap b { font-size: 10.5px; color: var(--muted); font-weight: 600; }

.toolbar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; align-items: center; }
.toolbar .search { flex: 1; min-width: 180px; }
.search {
  display: flex; align-items: center; gap: 7px; padding: 8px 11px;
  border-radius: 11px; background: rgba(8, 10, 14, 0.55); border: 1px solid var(--stroke);
}
.search:focus-within { border-color: rgba(124, 77, 255, 0.5); }
.search input { flex: 1; background: none; border: 0; outline: none; min-width: 0; }
.search input::placeholder { color: #565b66; }

.pill { padding: 7px 13px; border-radius: 999px; font-size: 12px; color: var(--muted); border: 1px solid var(--stroke); transition: 0.15s; }
.pill:hover { color: var(--text); }
.pill.on { color: #fff; background: rgba(101, 31, 255, 0.3); border-color: rgba(124, 77, 255, 0.5); }

table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
thead th {
  text-align: left; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.5px;
  color: var(--dim); font-weight: 600; padding: 9px 14px; border-bottom: 1px solid var(--stroke);
}
tbody td { padding: 10px 14px; border-bottom: 1px solid rgba(255, 255, 255, 0.04); vertical-align: middle; }
tbody tr:hover { background: rgba(255, 255, 255, 0.03); }
tbody tr:last-child td { border-bottom: 0; }

.user-cell { display: flex; align-items: center; gap: 9px; }
.av {
  width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center;
  font-size: 11px; font-weight: 600; color: #fff; flex: none; position: relative;
}
.av.online::after {
  content: ''; position: absolute; right: -1px; bottom: -1px; width: 8px; height: 8px;
  border-radius: 50%; background: var(--green); border: 2px solid #111318;
}
.user-cell strong { display: block; font-size: 12.5px; font-weight: 600; }
.user-cell small { color: var(--muted); font-size: 11px; }

.tag { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
.tag.owner { background: rgba(251, 191, 36, 0.16); color: var(--amber); }
.tag.mod { background: rgba(96, 165, 250, 0.16); color: var(--blue); }
.tag.user { background: rgba(255, 255, 255, 0.07); color: var(--muted); }
.tag.banned { background: rgba(248, 113, 113, 0.16); color: var(--red); }
.tag.ok { background: rgba(52, 211, 153, 0.14); color: var(--green); }

.row-actions { display: flex; gap: 4px; justify-content: flex-end; flex-wrap: wrap; }
.mini {
  padding: 5px 9px; border-radius: 8px; font-size: 11px;
  border: 1px solid var(--stroke); color: var(--muted); transition: 0.15s; white-space: nowrap;
}
.mini:hover { color: var(--text); background: rgba(255, 255, 255, 0.07); }
.mini.danger:hover { color: var(--red); border-color: rgba(248, 113, 113, 0.4); background: rgba(248, 113, 113, 0.1); }
.mini.accent { color: #cbb4ff; border-color: rgba(124, 77, 255, 0.4); background: rgba(101, 31, 255, 0.14); }

.empty { padding: 26px 16px; text-align: center; color: var(--muted); font-size: 12.5px; }

.gift-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 9px; }
.gift-tile {
  display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 13px 8px 10px;
  border-radius: 14px; background: rgba(255, 255, 255, 0.035); border: 1px solid var(--stroke);
}
.gift-tile .emoji { font-size: 30px; line-height: 1; }
.gift-tile strong { font-size: 12px; font-weight: 600; }
.gift-tile small { font-size: 10.5px; color: var(--muted); }
.gift-tile .meta { font-size: 10.5px; color: #b9a5ff; }
.gift-tile.off { opacity: 0.45; }

.log-row { display: flex; gap: 11px; padding: 10px 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.04); font-size: 12.5px; }
.log-row:last-child { border-bottom: 0; }
.log-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--accent-hi); margin-top: 6px; flex: none; }
.log-row .txt { flex: 1; min-width: 0; }
.log-row .txt small { display: block; color: var(--muted); font-size: 11px; margin-top: 1px; }
.log-row time { color: var(--dim); font-size: 11px; flex: none; }

.split { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 12px; }
@media (max-width: 1100px) { .split { grid-template-columns: 1fr; } }

.toasts { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; flex-direction: column; gap: 7px; align-items: center; z-index: 90; }
.toast {
  padding: 10px 17px; border-radius: 12px; font-size: 13px;
  background: rgba(24, 26, 32, 0.94); border: 1px solid var(--stroke-hi);
  backdrop-filter: blur(18px); box-shadow: 0 18px 40px rgba(0, 0, 0, 0.5); animation: toastIn 0.2s ease;
}
@keyframes toastIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

.modal {
  position: fixed; inset: 0; z-index: 70; display: grid; place-items: center; padding: 16px;
  background: rgba(4, 5, 8, 0.6); backdrop-filter: blur(10px);
}
.modal-card { width: min(420px, 100%); border-radius: 20px; padding: 20px; background: rgba(22, 24, 30, 0.96); border: 1px solid var(--stroke-hi); }
.modal-card h3 { margin: 0 0 4px; font-size: 16px; }
.modal-card p { margin: 0 0 14px; font-size: 12.5px; color: var(--muted); }
.modal-actions { display: flex; gap: 8px; margin-top: 6px; }
.modal-actions .cta { flex: 1.4; }
.ghost { padding: 12px 16px; border-radius: 12px; border: 1px solid var(--stroke); color: var(--muted); }
.ghost:hover { color: var(--text); }

@media (max-width: 820px) {
  .admin { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
  .rail { flex-direction: row; overflow-x: auto; padding: 0; }
  .rail-brand { display: none; }
  .rail-nav { flex-direction: row; overflow-x: auto; }
  .rail-item span { display: none; }
  .rail-foot { display: none; }
}
