<?php header('Content-Type: text/css; charset=utf-8'); header('Cache-Control: public, max-age=300'); ?>
*, *::before, *::after { box-sizing: border-box; }

:root {
  --bg: #08090c;
  --panel: rgba(22, 24, 29, 0.72);
  --panel-solid: #14161b;
  --stroke: rgba(255, 255, 255, 0.07);
  --stroke-hi: rgba(255, 255, 255, 0.14);
  --text: #f2f4f7;
  --muted: #8b8f9a;
  --dim: #5f6470;
  --accent: #651fff;
  --accent-hi: #8b5cff;
  --bubble-out: #6b39f5;
  --bubble-in: rgba(38, 41, 49, 0.92);
  --online: #34d399;
  --danger: #f87171;
  --radius: 18px;
}

html, body { height: 100%; margin: 0; }

body {
  font-family: Inter, "Segoe UI", system-ui, -apple-system, sans-serif;
  background: var(--bg);
  color: var(--text);
  overflow: hidden;
  -webkit-font-smoothing: antialiased;
}

button, input, textarea { font: inherit; color: inherit; }
button { border: 0; background: none; cursor: pointer; }
.hidden { display: none !important; }
.muted { color: var(--muted); }
.mobile-only { display: none; }

::-webkit-scrollbar { width: 8px; height: 8px; }
::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 8px; }
::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.2); }
::-webkit-scrollbar-track { background: transparent; }


.backdrop { position: fixed; inset: 0; z-index: 0; overflow: hidden; background: #08090c; }
.orb { position: absolute; border-radius: 50%; filter: blur(110px); opacity: 0.5; }
.orb-a { width: 42vw; height: 42vw; left: -10vw; top: -8vw; background: #4c1d95; }
.orb-b { width: 36vw; height: 36vw; right: -8vw; top: 6vh; background: #1e3a8a; }
.orb-c { width: 30vw; height: 30vw; left: 40vw; bottom: -16vw; background: #6d28d9; opacity: 0.35; }
.mesh {
  position: absolute; inset: 0; opacity: 0.035;
  background-image: radial-gradient(#fff 0.5px, transparent 0.6px);
  background-size: 3px 3px;
}

.glass {
  background: var(--panel);
  border: 1px solid var(--stroke);
  backdrop-filter: blur(32px) saturate(150%);
  -webkit-backdrop-filter: blur(32px) saturate(150%);
  box-shadow: 0 28px 70px rgba(0, 0, 0, 0.55);
}

.stage { position: relative; z-index: 1; height: 100vh; height: 100dvh; padding: 12px; display: flex; }


.auth { flex: 1; display: grid; place-items: center; overflow: auto; padding: 12px; }

.auth-card {
  width: min(404px, 100%);
  border-radius: 26px;
  padding: 26px;
  animation: rise 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
@keyframes rise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

.mark { display: flex; gap: 12px; align-items: center; margin-bottom: 22px; }
.mark-logo {
  width: 44px; height: 44px; border-radius: 14px;
  display: grid; place-items: center; font-weight: 700; letter-spacing: 0.4px;
  background: linear-gradient(140deg, #7c4dff, #3b82f6);
  box-shadow: 0 10px 26px rgba(101, 31, 255, 0.4);
}
.mark strong { display: block; font-size: 16px; }
.mark small { color: var(--muted); font-size: 12px; }

.auth-body h1 { margin: 0 0 5px; font-size: 23px; letter-spacing: -0.4px; }
.auth-body .muted { font-size: 13px; margin: 0 0 18px; }

.field { display: block; margin-bottom: 13px; }
.field > span { display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px; }
.field em { font-style: normal; color: var(--dim); }

.field input {
  width: 100%;
  padding: 12px 14px;
  border-radius: 13px;
  background: rgba(8, 10, 14, 0.6);
  border: 1px solid var(--stroke);
  outline: none;
  transition: border-color 0.16s, box-shadow 0.16s;
}
.field input:focus { border-color: rgba(124, 77, 255, 0.6); box-shadow: 0 0 0 3px rgba(101, 31, 255, 0.16); }
.field input::placeholder { color: #565b66; }

.inline { display: flex; gap: 8px; align-items: center; }
.prefix { color: var(--dim); padding-left: 3px; }

.ghost {
  padding: 11px 13px; border-radius: 12px; font-size: 13px;
  border: 1px solid var(--stroke); background: rgba(255, 255, 255, 0.02);
  color: var(--muted); transition: 0.16s; white-space: nowrap;
}
.ghost:hover { color: var(--text); border-color: var(--stroke-hi); background: rgba(255, 255, 255, 0.06); }
.ghost.wide { flex: 1; }

.cta {
  width: 100%; padding: 13px 18px; border-radius: 13px; font-weight: 600;
  background: linear-gradient(135deg, #6c2ff5, #8c4dff);
  box-shadow: 0 12px 30px rgba(101, 31, 255, 0.32);
  transition: filter 0.16s, transform 0.12s;
}
.cta:hover { filter: brightness(1.08); }
.cta:active { transform: scale(0.995); }
.cta:disabled { opacity: 0.5; }

.link { color: #b49bff; font-weight: 600; padding: 0; }
.link:hover { text-decoration: underline; }
.switch-line { text-align: center; font-size: 13px; color: var(--muted); margin: 15px 0 0; display: flex; flex-wrap: wrap; gap: 4px; align-items: center; justify-content: center; }
.err { color: var(--danger); font-size: 12.5px; min-height: 17px; margin: 3px 0 8px; }

.steps { display: flex; gap: 6px; margin-bottom: 16px; }
.steps i { height: 3px; flex: 1; border-radius: 3px; background: rgba(255, 255, 255, 0.09); transition: background 0.25s; }
.steps i.on { background: linear-gradient(90deg, #7c4dff, #3b82f6); }

.strength { display: flex; gap: 5px; }
.strength i { height: 3px; flex: 1; border-radius: 3px; background: rgba(255, 255, 255, 0.08); transition: background 0.2s; }
.hint { font-size: 11.5px; color: var(--muted); margin: 7px 0 0; line-height: 1.45; }
.agree { display: flex; gap: 9px; font-size: 12.5px; color: var(--muted); line-height: 1.45; }
.agree input { accent-color: var(--accent-hi); margin-top: 2px; }
.row { display: flex; gap: 9px; margin-top: 4px; }
.row .cta { flex: 1.6; }


.app { flex: 1; display: grid; grid-template-columns: 322px minmax(0, 1fr); gap: 10px; min-height: 0; }

.sidebar { border-radius: 20px; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }

.sidebar-top {
  display: grid; grid-template-columns: auto 1fr auto; gap: 9px; align-items: center;
  padding: 12px; border-bottom: 1px solid var(--stroke);
}

.avatar {
  width: 38px; height: 38px; border-radius: 50%; flex: none;
  display: grid; place-items: center; font-weight: 600; font-size: 13px;
  color: #fff; position: relative; background: #3a3f4b; letter-spacing: 0.3px;
  overflow: hidden;
}
.avatar.sm { width: 36px; height: 36px; font-size: 12px; }
.avatar.lg { width: 92px; height: 92px; font-size: 30px; }
.avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.avatar.online::after {
  content: ''; position: absolute; right: -1px; bottom: -1px;
  width: 10px; height: 10px; border-radius: 50%;
  background: var(--online); border: 2px solid #12141a;
}

.search {
  display: flex; align-items: center; gap: 7px; padding: 8px 11px;
  border-radius: 12px; background: rgba(8, 10, 14, 0.55); border: 1px solid var(--stroke);
}
.search:focus-within { border-color: rgba(124, 77, 255, 0.5); }
.search svg { width: 16px; height: 16px; fill: none; stroke: var(--muted); stroke-width: 2; }
.search input { flex: 1; min-width: 0; background: none; border: 0; outline: none; }
.search input::placeholder { color: #565b66; }

.icon-btn {
  width: 36px; height: 36px; border-radius: 11px; flex: none;
  display: grid; place-items: center; color: var(--muted);
  border: 1px solid transparent; transition: 0.16s;
}
.icon-btn:hover { color: var(--text); background: rgba(255, 255, 255, 0.06); border-color: var(--stroke); }
.icon-btn svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }

.chips { display: flex; gap: 6px; padding: 10px 12px 4px; overflow-x: auto; }
.chip {
  padding: 5px 12px; border-radius: 999px; font-size: 12px; white-space: nowrap;
  color: var(--muted); border: 1px solid var(--stroke); transition: 0.16s;
}
.chip:hover { color: var(--text); }
.chip.on { color: #fff; background: rgba(101, 31, 255, 0.32); border-color: rgba(124, 77, 255, 0.5); }

.room-list { flex: 1; overflow-y: auto; padding: 4px 7px 10px; min-height: 0; }

.room {
  width: 100%; display: grid; grid-template-columns: auto 1fr auto; gap: 10px;
  align-items: center; padding: 9px; border-radius: 13px; text-align: left;
}
.room:hover { background: rgba(255, 255, 255, 0.045); }
.room.active { background: rgba(101, 31, 255, 0.24); }
.room-main { min-width: 0; }
.room-head { display: flex; align-items: baseline; gap: 6px; }
.room-head strong { font-size: 13.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.room-time { margin-left: auto; font-size: 10.5px; color: var(--dim); flex: none; }
.room-preview { display: flex; gap: 5px; align-items: baseline; margin-top: 1px; }
.room-preview span { font-size: 12px; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.badge {
  min-width: 19px; height: 19px; padding: 0 6px; border-radius: 999px;
  background: linear-gradient(135deg, #7c4dff, #3b82f6); color: #fff;
  font-size: 10.5px; font-weight: 600; display: grid; place-items: center; flex: none;
}
.badge.muted { background: rgba(255, 255, 255, 0.1); }

.empty-list { padding: 24px 14px; text-align: center; color: var(--muted); font-size: 12.5px; line-height: 1.5; }

.sidebar-nav { display: flex; gap: 4px; padding: 9px; border-top: 1px solid var(--stroke); }
.nav {
  flex: 1; display: flex; flex-direction: column; align-items: center; gap: 3px;
  padding: 7px 3px; border-radius: 12px; color: var(--muted); font-size: 10.5px; transition: 0.16s;
}
.nav svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
.nav:hover { color: var(--text); background: rgba(255, 255, 255, 0.045); }
.nav.on { color: #c4b0ff; background: rgba(101, 31, 255, 0.2); }


.chat { border-radius: 20px; display: flex; flex-direction: column; min-height: 0; overflow: hidden; position: relative; }
.chat::before {
  content: ''; position: absolute; inset: 0; pointer-events: none;
  background: radial-gradient(600px 440px at 20% 0%, rgba(101, 31, 255, 0.14), transparent 60%),
              radial-gradient(520px 400px at 88% 100%, rgba(59, 130, 246, 0.12), transparent 60%);
}

.chat-empty { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; padding: 30px; position: relative; }
.chat-empty h2 { margin: 14px 0 0; font-size: 18px; font-weight: 600; }
.chat-empty p { max-width: 300px; font-size: 13px; }

.empty-art { position: relative; width: 120px; height: 88px; }
.eb { position: absolute; border-radius: 14px; border: 1px solid var(--stroke); background: rgba(255, 255, 255, 0.05); }
.eb1 { width: 68px; height: 42px; left: 4px; top: 6px; border-radius: 14px 14px 14px 4px; }
.eb2 { width: 58px; height: 36px; right: 0; top: 28px; border-radius: 14px 14px 4px 14px; background: rgba(101, 31, 255, 0.35); }
.eb3 { width: 30px; height: 20px; left: 26px; bottom: 2px; border-radius: 9px; }

.chat-window { flex: 1; display: flex; flex-direction: column; min-height: 0; position: relative; }

.chat-top {
  display: flex; align-items: center; gap: 8px; padding: 10px 12px;
  border-bottom: 1px solid var(--stroke); background: rgba(12, 14, 18, 0.4);
  backdrop-filter: blur(18px); z-index: 2;
}
.chat-peer { display: flex; align-items: center; gap: 9px; text-align: left; min-width: 0; padding: 2px 6px; border-radius: 11px; }
.chat-peer:hover { background: rgba(255, 255, 255, 0.05); }
.chat-peer-txt { display: flex; flex-direction: column; min-width: 0; }
.chat-peer-txt strong { font-size: 14px; }
.chat-peer-txt small { font-size: 11.5px; color: var(--muted); }
.chat-peer-txt small.online { color: var(--online); }
.chat-tools { margin-left: auto; display: flex; gap: 2px; }

.messages { flex: 1; overflow-y: auto; padding: 16px 16px 6px; display: flex; flex-direction: column; gap: 7px; }

.msg { display: flex; gap: 8px; align-items: flex-end; max-width: 74%; animation: pop 0.2s ease; }
.msg.out { margin-left: auto; flex-direction: row-reverse; }
@keyframes pop { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

.bubble {
  padding: 8px 12px 6px; border-radius: 15px; background: var(--bubble-in);
  line-height: 1.42; font-size: 13.5px; word-break: break-word; white-space: pre-wrap;
}
.msg.out .bubble { background: var(--bubble-out); border-bottom-right-radius: 5px; }
.msg:not(.out) .bubble { border-bottom-left-radius: 5px; }
.sender-name { display: block; font-size: 11.5px; font-weight: 600; color: #b9a5ff; margin-bottom: 2px; }
.meta { display: flex; align-items: center; gap: 4px; justify-content: flex-end; font-size: 10px; color: rgba(255, 255, 255, 0.55); margin-top: 2px; }
.tick { font-size: 10px; letter-spacing: -2px; }

.day {
  align-self: center; font-size: 11px; color: var(--muted); padding: 3px 11px;
  border-radius: 999px; background: rgba(8, 10, 14, 0.5); border: 1px solid var(--stroke); margin: 5px 0;
}

.typing { min-height: 17px; padding: 0 18px 3px; font-size: 11.5px; color: #b49bff; }

.composer { display: flex; align-items: flex-end; gap: 9px; padding: 9px 12px 12px; }
.composer textarea {
  flex: 1; resize: none; max-height: 130px; padding: 11px 14px; border-radius: 15px;
  background: rgba(8, 10, 14, 0.6); border: 1px solid var(--stroke); outline: none; line-height: 1.4;
}
.composer textarea:focus { border-color: rgba(124, 77, 255, 0.5); }
.composer textarea::placeholder { color: #565b66; }
.send {
  width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center; flex: none;
  background: linear-gradient(135deg, #6c2ff5, #8c4dff); box-shadow: 0 10px 24px rgba(101, 31, 255, 0.35);
}
.send svg { width: 19px; height: 19px; fill: none; stroke: #fff; stroke-width: 1.9; stroke-linejoin: round; }
.send:active { transform: scale(0.95); }


.panel {
  position: fixed; top: 12px; right: 12px; bottom: 12px;
  width: min(420px, calc(100vw - 24px)); border-radius: 20px;
  transform: translateX(calc(100% + 22px));
  transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
  overflow: hidden; z-index: 30; display: flex; flex-direction: column;
}
.panel.open { transform: none; }
.panel-close { position: absolute; top: 10px; right: 10px; z-index: 5; background: rgba(8, 10, 14, 0.5); backdrop-filter: blur(10px); }
.panel-body { flex: 1; overflow-y: auto; }


.prof-top { padding: 26px 20px 14px; text-align: center; background: linear-gradient(180deg, rgba(101, 31, 255, 0.22), transparent); }
.prof-avatar-wrap { position: relative; width: 96px; height: 96px; margin: 0 auto 12px; }
.prof-avatar { width: 96px; height: 96px; border-radius: 50%; display: grid; place-items: center; font-size: 32px; font-weight: 600; color: #fff; position: relative; overflow: hidden; }
.prof-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.frame-ring { position: absolute; inset: -7px; border-radius: 50%; pointer-events: none; }
.frame-ring.gold { background: conic-gradient(from 0deg, #fcd34d, #f59e0b, #fef3c7, #f59e0b, #fcd34d); padding: 3px; -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); }
.frame-ring.violet { background: conic-gradient(from 90deg, #a78bfa, #7c3aed, #c4b5fd, #7c3aed, #a78bfa); padding: 3px; -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); }
.frame-ring.mint { background: conic-gradient(from 180deg, #6ee7b7, #10b981, #a7f3d0, #10b981, #6ee7b7); padding: 3px; -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); mask: radial-gradient(farthest-side, transparent calc(100% - 4px), #000 calc(100% - 3px)); }
.prof-emoji-badge { position: absolute; right: -2px; bottom: -2px; width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-size: 15px; background: #171a21; border: 2px solid #0b0d10; }

.prof-name { font-size: 22px; font-weight: 700; letter-spacing: -0.3px; margin: 0; }
.prof-name .tag { color: var(--dim); font-weight: 500; font-size: 17px; margin-left: 2px; }
.prof-status { display: inline-flex; align-items: center; gap: 6px; margin-top: 7px; font-size: 12.5px; color: var(--muted); }
.dot { width: 6px; height: 6px; border-radius: 50%; background: var(--dim); }
.dot.on { background: var(--online); box-shadow: 0 0 8px rgba(52, 211, 153, 0.6); }

.prof-actions { display: grid; grid-template-columns: repeat(4, 1fr); gap: 7px; padding: 0 16px 14px; }
.action {
  display: flex; flex-direction: column; align-items: center; gap: 5px;
  padding: 11px 4px 9px; border-radius: 14px; font-size: 11px;
  background: rgba(255, 255, 255, 0.055); border: 1px solid var(--stroke);
  color: var(--text); transition: 0.16s;
}
.action:hover { background: rgba(255, 255, 255, 0.09); }
.action svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
.action.accent { background: linear-gradient(135deg, #6c2ff5, #8c4dff); border-color: transparent; }

.music-line { padding: 0 18px 12px; font-size: 12px; color: var(--muted); text-align: center; }
.music-line b { color: var(--text); font-weight: 500; }

.prof-tags { display: flex; flex-wrap: wrap; gap: 5px; justify-content: center; padding: 0 18px 14px; }
.prof-tags span { font-size: 11.5px; color: #b9a5ff; border: 1px solid rgba(124, 77, 255, 0.3); background: rgba(101, 31, 255, 0.12); padding: 3px 9px; border-radius: 999px; }

.subs { padding: 0 20px 16px; font-size: 13px; color: var(--muted); }
.subs b { color: var(--text); font-weight: 600; }

.block { margin: 0 12px 8px; border-radius: 15px; overflow: hidden; background: rgba(10, 12, 16, 0.5); border: 1px solid var(--stroke); }
.block-title { font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: var(--dim); margin: 14px 20px 7px; }

.bio { padding: 13px 15px; font-size: 13.5px; line-height: 1.5; white-space: pre-wrap; }

.tabs { display: flex; gap: 4px; padding: 0 12px; margin-top: 12px; border-bottom: 1px solid var(--stroke); }
.tab { padding: 10px 13px; font-size: 12.5px; color: var(--muted); border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab.on { color: var(--text); border-bottom-color: var(--accent-hi); }

.tab-body { padding: 12px; }

.gift-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); gap: 8px; }
.gift-card { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 8px 4px; border-radius: 12px; background: rgba(255, 255, 255, 0.04); border: 1px solid var(--stroke); font-size: 10px; color: var(--muted); }
.gift-emoji { font-size: 22px; line-height: 1; }
.gift-rarity-legendary { box-shadow: 0 0 0 1px rgba(167, 139, 250, 0.5), 0 0 18px rgba(139, 92, 246, 0.28); }
.gift-rarity-epic { box-shadow: 0 0 0 1px rgba(96, 165, 250, 0.45); }
.gift-rarity-rare { box-shadow: 0 0 0 1px rgba(110, 231, 183, 0.35); }

.list-row { display: flex; align-items: center; gap: 11px; padding: 12px 14px; border-bottom: 1px solid var(--stroke); width: 100%; text-align: left; font-size: 13.5px; }
.list-row:last-child { border-bottom: 0; }
button.list-row:hover { background: rgba(255, 255, 255, 0.05); }
.list-main { flex: 1; min-width: 0; }
.list-main small { display: block; color: var(--muted); font-size: 11.5px; margin-top: 2px; line-height: 1.4; }
.list-icon { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; background: rgba(255, 255, 255, 0.06); color: #b49bff; flex: none; }
.list-icon svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
.list-row.danger { color: var(--danger); }
.list-row.danger .list-icon { color: var(--danger); background: rgba(248, 113, 113, 0.12); }

.switch { position: relative; width: 42px; height: 25px; flex: none; }
.switch input { opacity: 0; width: 0; height: 0; }
.switch span { position: absolute; inset: 0; border-radius: 999px; background: rgba(255, 255, 255, 0.13); transition: background 0.2s; }
.switch span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 19px; height: 19px; border-radius: 50%; background: #fff; transition: transform 0.2s; }
.switch input:checked + span { background: linear-gradient(135deg, #6c2ff5, #8c4dff); }
.switch input:checked + span::after { transform: translateX(17px); }

.edit-field { padding: 5px 14px 12px; }
.edit-field input, .edit-field textarea {
  width: 100%; padding: 10px 12px; border-radius: 11px; background: rgba(8, 10, 14, 0.6);
  border: 1px solid var(--stroke); outline: none; resize: vertical;
}
.edit-field input:focus, .edit-field textarea:focus { border-color: rgba(124, 77, 255, 0.5); }
.emoji-picker { display: flex; flex-wrap: wrap; gap: 5px; padding: 6px 14px 12px; }
.emoji-picker button { width: 34px; height: 34px; border-radius: 9px; font-size: 17px; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--stroke); }
.emoji-picker button.on { background: rgba(101, 31, 255, 0.35); border-color: rgba(124, 77, 255, 0.6); }
.frame-picker { display: flex; gap: 8px; padding: 0 14px 14px; }
.frame-picker button { flex: 1; padding: 9px 4px; border-radius: 11px; font-size: 11px; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--stroke); color: var(--muted); }
.frame-picker button.on { border-color: rgba(124, 77, 255, 0.6); color: var(--text); background: rgba(101, 31, 255, 0.18); }


.overlay {
  position: fixed; inset: 0; z-index: 60; display: grid; place-items: center; padding: 16px;
  background: rgba(4, 5, 8, 0.6); backdrop-filter: blur(10px); animation: fade 0.18s ease;
}
@keyframes fade { from { opacity: 0; } to { opacity: 1; } }

.sheet { width: min(440px, 100%); border-radius: 20px; padding: 18px; max-height: 88vh; overflow-y: auto; }
.sheet-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.sheet-top h3 { margin: 0; font-size: 16px; }
.results { max-height: 210px; overflow-y: auto; margin-bottom: 4px; }
.divider { display: flex; align-items: center; gap: 9px; color: var(--dim); font-size: 11.5px; margin: 12px 0; }
.divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--stroke); }

.gift-sheet-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(82px, 1fr)); gap: 8px; margin-bottom: 12px; }
.gift-option { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 10px 4px 8px; border-radius: 13px; border: 1px solid var(--stroke); background: rgba(255, 255, 255, 0.04); transition: 0.16s; position: relative; }
.gift-option:hover { background: rgba(255, 255, 255, 0.08); }
.gift-option.on { border-color: rgba(124, 77, 255, 0.7); background: rgba(101, 31, 255, 0.2); }
.gift-option .gift-emoji { font-size: 26px; }
.gift-option small { font-size: 10px; color: var(--muted); }
.gift-option .price { font-size: 10px; color: #b9a5ff; font-weight: 600; }
.gift-preview { display: flex; justify-content: center; margin-bottom: 10px; }
.gift-preview .gift-emoji { font-size: 54px; }

.toasts { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; flex-direction: column; gap: 7px; align-items: center; z-index: 90; }
.toast {
  padding: 10px 17px; border-radius: 12px; font-size: 13px;
  background: rgba(24, 26, 32, 0.92); border: 1px solid var(--stroke-hi);
  backdrop-filter: blur(18px); box-shadow: 0 18px 40px rgba(0, 0, 0, 0.5); animation: toastIn 0.22s ease;
}
@keyframes toastIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }


@media (max-width: 1040px) {
  .app { grid-template-columns: 288px minmax(0, 1fr); }
  .msg { max-width: 84%; }
}

@media (max-width: 820px) {
  .stage { padding: 0; }
  .app { grid-template-columns: 1fr; gap: 0; }
  .sidebar, .chat { border-radius: 0; border: 0; }
  .mobile-only { display: grid; }
  .app[data-view="chat"] .sidebar { display: none; }
  .app:not([data-view="chat"]) .chat { display: none; }
  .panel { top: 0; right: 0; bottom: 0; width: 100%; border-radius: 0; }
  .chat { height: 100dvh; }
  .msg { max-width: 88%; }
}
