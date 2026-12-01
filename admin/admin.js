const API = '/api';
const SESSION_API = '/admin/api.php';
const ADMIN_API = '/admin/api.php';
const TOKEN_KEY = 'zayenmassage_token';

const $ = (id) => document.getElementById(id);
const mk = (tag, cls, text) => {
  const node = document.createElement(tag);
  if (cls) node.className = cls;
  if (text !== undefined) node.textContent = text;
  return node;
};

const state = { token: localStorage.getItem(TOKEN_KEY) || '', tab: 'overview', userFilter: 'all', userQuery: '' };

class ApiError extends Error {
  constructor(message, code, status) {
    super(message);
    this.code = code;
    this.status = status;
  }
}

async function api(path, { method = 'GET', body, auth = true } = {}, base = '/api/admin') {
  const headers = {};
  if (body !== undefined) headers['content-type'] = 'application/json; charset=utf-8';
  if (auth && state.token) headers.authorization = `Bearer ${state.token}`;
  const res = await fetch(base + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  const text = await res.text();
  let data = {};
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      throw new ApiError('Сервер вернул неожиданный ответ', 'bad_response', res.status);
    }
  }
  if (!res.ok) throw new ApiError(data.message || 'Ошибка', data.error || 'error', res.status);
  return data;
}

function toast(message) {
  const node = mk('div', 'toast', message);
  $('toasts').append(node);
  setTimeout(() => {
    node.style.opacity = '0';
    node.style.transition = '0.2s';
    setTimeout(() => node.remove(), 200);
  }, 2400);
}

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fmt = (n) => Number(n ?? 0).toLocaleString('ru-RU');
const dt = (iso) => new Date(iso).toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });

function avatarHtml(user) {
  const bg = `linear-gradient(140deg, ${user.avatarColor || '#444'}, ${shade(user.avatarColor || '#444', -38)})`;
  const mark = user.avatarEmoji || user.initials || '?';
  return `<span class="av ${user.online ? 'online' : ''}" style="background:${bg}">${esc(mark)}</span>`;
}

function shade(hex, amount) {
  const clean = String(hex).replace('#', '');
  const num = parseInt(clean, 16);
  const clamp = (v) => Math.max(0, Math.min(255, v));
  const r = clamp((num >> 16) + amount);
  const g = clamp(((num >> 8) & 0xff) + amount);
  const b = clamp((num & 0xff) + amount);
  return `#${((r << 16) | (g << 8) | b).toString(16).padStart(6, '0')}`;
}

const TITLES = {
  overview: ['Обзор', 'Всё о вашем ZayenMassage в одном экране'],
  users: ['Пользователи', 'Поиск, бан, роли и личные сообщения'],
  rooms: ['Чаты', 'Личные диалоги, группы и общий чат'],
  messages: ['Сообщения', 'Последняя активность во всех чатах'],
  gifts: ['Подарки', 'Каталог, цена, популярность и выручка'],
  broadcast: ['Рассылка', 'Сообщение всем пользователям сервиса'],
  settings: ['Настройки', 'Регистрация, режим обслуживания, приветствие'],
  events: ['Журнал', 'Что происходило в системе'],
};

async function boot() {
  if (!state.token) return showGate();
  try {
    const session = await api('/session');
    if (!session.owner) {
      state.token = '';
      localStorage.removeItem(TOKEN_KEY);
      return showGate('Нужен аккаунт владельца');
    }
    $('whoName').textContent = '@' + session.account.username;
    showAdmin();
  } catch (error) {
    showGate(error.message);
  }
}

function showGate(message = '') {
  $('gate').classList.remove('hidden');
  $('adminApp').classList.add('hidden');
  $('gateError').textContent = message;
}

function showAdmin() {
  $('gate').classList.add('hidden');
  $('adminApp').classList.remove('hidden');
  render();
}

$('gateForm').addEventListener('submit', async (event) => {
  event.preventDefault();
  const login = $('gateLogin').value.trim();
  const password = $('gatePass').value;
  if (!login || !password) {
    $('gateError').textContent = 'Заполните оба поля';
    return;
  }
  try {
    const data = await api('/auth/login', { method: 'POST', body: { login, password }, auth: false });
    state.token = data.token;
    localStorage.setItem(TOKEN_KEY, data.token);
    const session = await api('/session');
    if (!session.owner) {
      state.token = '';
      localStorage.removeItem(TOKEN_KEY);
      throw new ApiError('У этого аккаунта нет прав владельца', 'forbidden', 403);
    }
    $('whoName').textContent = '@' + session.account.username;
    $('gatePass').value = '';
    showAdmin();
    toast('Добро пожаловать, владелец');
  } catch (error) {
    $('gateError').textContent = error.message;
  }
});

$('railNav').addEventListener('click', (event) => {
  const item = event.target.closest('.rail-item');
  if (!item) return;
  state.tab = item.dataset.tab;
  document.querySelectorAll('.rail-item').forEach((n) => n.classList.toggle('on', n === item));
  render();
});

$('refreshBtn').addEventListener('click', () => render(true));

$('railLogout').addEventListener('click', async () => {
  try {
    await api('/auth/logout', { method: 'POST' });
  } catch {
  }
  state.token = '';
  localStorage.removeItem(TOKEN_KEY);
  showGate();
});

async function render(silent = false) {
  const [title, sub] = TITLES[state.tab] || ['Панель', ''];
  $('pageTitle').textContent = title;
  $('pageSub').textContent = sub;
  const panels = $('panels');
  if (!silent) panels.innerHTML = '<div class="empty">Загрузка…</div>';
  try {
    if (state.tab === 'overview') await renderOverview(panels);
    if (state.tab === 'users') await renderUsers(panels);
    if (state.tab === 'rooms') await renderRooms(panels);
    if (state.tab === 'messages') await renderMessages(panels);
    if (state.tab === 'gifts') await renderGifts(panels);
    if (state.tab === 'broadcast') await renderBroadcast(panels);
    if (state.tab === 'settings') await renderSettings(panels);
    if (state.tab === 'events') await renderEvents(panels);
  } catch (error) {
    panels.innerHTML = `<div class="empty">${esc(error.message)}</div>`;
    if (error.status === 401) showGate('Сессия истекла, войдите заново');
  }
}

async function renderOverview(panels) {
  const data = await api('/overview', {});
  const t = data.overview.totals;
  const a = data.overview.activity;
  const max = Math.max(1, ...data.chart.map((d) => d.count));
  panels.innerHTML = `
    <div class="stat-grid">
      <div class="stat"><small>Пользователи</small><b>${fmt(t.users)}</b><i>+${fmt(a.users24h)} за сутки</i></div>
      <div class="stat green"><small>Сейчас онлайн</small><b>${fmt(t.online)}</b><i>${fmt(t.sessions)} активных сессий</i></div>
      <div class="stat blue"><small>Сообщения</small><b>${fmt(t.messages)}</b><i>+${fmt(a.messages24h)} за сутки</i></div>
      <div class="stat"><small>Чаты</small><b>${fmt(t.rooms)}</b><i>включая общий</i></div>
      <div class="stat amber"><small>Подарки</small><b>${fmt(t.gifts)}</b><i>+${fmt(a.gifts24h)} за сутки</i></div>
      <div class="stat"><small>Выручка подарков</small><b>${fmt(data.overview.giftRevenue)} ₽</b><i>${fmt(t.giftCatalog)} позиций в каталоге</i></div>
    </div>

    <div class="split">
      <div class="card">
        <div class="card-head"><h2>Активность за неделю</h2><small>сообщений в день</small></div>
        <div class="card-body">
          <div class="chart">
            ${data.chart
              .map(
                (d) => `<div class="bar-wrap"><b>${d.count}</b><div class="bar" style="height:${Math.round((d.count / max) * 100)}%"></div><span>${esc(d.label)}</span></div>`,
              )
              .join('')}
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2>Аккаунт владельца</h2></div>
        <div class="card-body">
          <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px">
            <span class="av" style="width:44px;height:44px;font-size:15px;background:linear-gradient(140deg,#7c4dff,#3b82f6)">👑</span>
            <div><strong style="display:block;font-size:14px">@${esc(data.account.username)}</strong>
            <small class="muted" style="font-size:12px">${esc(data.account.email)}</small></div>
          </div>
          <div class="list-row" style="padding:0;border:0;display:flex;justify-content:space-between;font-size:12.5px;color:var(--muted)">
            <span>Роль</span><span class="tag owner">owner</span>
          </div>
          <p style="margin:12px 0 0;font-size:12px;color:var(--muted);line-height:1.5">
            Вы видите всё: пользователей, чаты, сообщения, подарки и журнал действий. Ограничения действуют только на ваш аккаунт.
          </p>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Последние сообщения</h2><small>${fmt(data.recentMessages.length)}</small></div>
      <div class="card-body flush">
        ${data.recentMessages.length
          ? data.recentMessages
              .map(
                (m) => `<div class="log-row"><div class="log-dot"></div><div class="txt"><strong style="font-size:12.5px">${esc(m.author)}</strong>
                  <div style="color:var(--muted);font-size:12.5px;margin-top:2px">${esc(m.text)}</div></div>
                  <time>${dt(m.createdAt)}</time></div>`,
              )
              .join('')
          : '<div class="empty">Сообщений пока нет</div>'}
      </div>
    </div>
  `;
}

async function renderUsers(panels) {
  const params = new URLSearchParams({ q: state.userQuery, filter: state.userFilter });
  const { users } = await api(`/users?${params}`);
  panels.innerHTML = `
    <div class="toolbar">
      <div class="search">
        <svg viewBox="0 0 24 24" style="width:15px;height:15px;fill:none;stroke:#8b8f9a;stroke-width:2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input id="userSearch" placeholder="Поиск по имени, @username или email" value="${esc(state.userQuery)}">
      </div>
      ${[['all', 'Все'], ['online', 'Онлайн'], ['banned', 'Забаненные'], ['admins', 'Админы']]
        .map(([key, label]) => `<button class="pill ${state.userFilter === key ? 'on' : ''}" data-filter="${key}" type="button">${label}</button>`)
        .join('')}
    </div>
    <div class="card">
      <div class="card-head"><h2>Пользователи</h2><small>${fmt(users.length)}</small></div>
      <div class="card-body flush">
        ${users.length ? `<table>
          <thead><tr><th>Пользователь</th><th>Роль</th><th>Статус</th><th>Сообщений</th><th>Подарков</th><th>Регистрация</th><th></th></tr></thead>
          <tbody>
          ${users
            .map(
              (u) => `<tr>
                <td><div class="user-cell">${avatarHtml(u)}<div><strong>${esc(u.fullName)}</strong><small>@${esc(u.username)} · ${esc(u.email)}</small></div></div></td>
                <td><span class="tag ${u.role === 'owner' ? 'owner' : u.role === 'moderator' ? 'mod' : 'user'}">${esc(u.role)}</span></td>
                <td>${u.banned ? '<span class="tag banned">бан</span>' : u.online ? '<span class="tag ok">онлайн</span>' : '<span class="tag user">офлайн</span>'}</td>
                <td>${fmt(u.messages)}</td>
                <td>${fmt(u.giftsReceived)}</td>
                <td class="muted">${dt(u.createdAt)}</td>
                <td><div class="row-actions">
                  ${u.role === 'owner'
                    ? '<button class="mini accent" data-msg="' + esc(u.id) + '">Написать</button>'
                    : `
                      <button class="mini accent" data-msg="${esc(u.id)}">Написать</button>
                      ${u.banned
                        ? `<button class="mini" data-unban="${esc(u.id)}">Разбан</button>`
                        : `<button class="mini danger" data-ban="${esc(u.id)}">Бан</button>`}
                      <button class="mini" data-role="${esc(u.id)}">${u.role === 'moderator' ? 'Забрать роль' : 'Сделать модером'}</button>
                      <button class="mini danger" data-del="${esc(u.id)}">Удалить</button>`}
                </div></td>
              </tr>`,
            )
            .join('')}
          </tbody></table>` : '<div class="empty">Пользователей не найдено</div>'}
      </div>
    </div>
  `;

  const search = $('userSearch');
  let timer;
  search.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      state.userQuery = search.value.trim();
      render(true);
    }, 260);
  });
  panels.querySelectorAll('[data-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.userFilter = btn.dataset.filter;
      render(true);
    });
  });

  panels.querySelectorAll('[data-ban]').forEach((btn) =>
    btn.addEventListener('click', () => modal('Забанить пользователя', 'Укажите причину — её увидит сам пользователь при входе.', async (value) => {
      await api(`/users/${btn.dataset.ban}/ban`, { method: 'POST', body: { reason: value || 'Нарушение правил' } });
      toast('Пользователь забанен');
      render(true);
    }, { placeholder: 'Причина бана' })),
  );
  panels.querySelectorAll('[data-unban]').forEach((btn) =>
    btn.addEventListener('click', async () => {
      await api(`/users/${btn.dataset.unban}/unban`, { method: 'POST' });
      toast('Бан снят');
      render(true);
    }),
  );
  panels.querySelectorAll('[data-role]').forEach((btn) =>
    btn.addEventListener('click', async () => {
      const row = btn.closest('tr');
      const isMod = row.textContent.includes('moderator');
      await api(`/users/${btn.dataset.role}/role`, { method: 'POST', body: { role: isMod ? 'user' : 'moderator' } });
      toast(isMod ? 'Роль снята' : 'Назначен модератор');
      render(true);
    }),
  );
  panels.querySelectorAll('[data-del]').forEach((btn) =>
    btn.addEventListener('click', () => modal('Удалить пользователя?', 'Аккаунт, сессии и сообщения будут удалены безвозвратно.', async () => {
      await api(`/users/${btn.dataset.del}/delete`, { method: 'POST' });
      toast('Пользователь удалён');
      render(true);
    })),
  );
  panels.querySelectorAll('[data-msg]').forEach((btn) =>
    btn.addEventListener('click', () => modal('Сообщение от владельца', 'Отправится в общий чат и придёт пользователю.', async (value) => {
      if (!value?.trim()) throw new Error('Введите текст');
      await api(`/users/${btn.dataset.msg}/message`, { method: 'POST', body: { text: value.trim() } });
      toast('Сообщение отправлено');
      render(true);
    }, { placeholder: 'Текст сообщения' })),
  );
}

async function renderRooms(panels) {
  const { rooms } = await api('/rooms');
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Все чаты</h2><small>${fmt(rooms.length)}</small></div>
      <div class="card-body flush">
        ${rooms.length ? `<table>
          <thead><tr><th>Чат</th><th>Тип</th><th>Участники</th><th>Сообщений</th><th>Последнее</th></tr></thead>
          <tbody>${rooms
            .map(
              (r) => `<tr>
                <td><strong>${esc(r.title)}</strong><div class="muted" style="font-size:11px">${esc(r.id)}</div></td>
                <td><span class="tag ${r.kind === 'general' ? 'mod' : r.kind === 'group' ? 'owner' : 'user'}">${r.kind === 'general' ? 'общий' : r.kind === 'group' ? 'группа' : 'личный'}</span></td>
                <td class="muted" style="font-size:11.5px">${r.members.length ? esc(r.members.join(', ')) : '—'}</td>
                <td>${fmt(r.messages)}</td>
                <td class="muted">${r.lastMessage ? esc(r.lastMessage.text.slice(0, 40)) : '—'}</td>
              </tr>`,
            )
            .join('')}</tbody></table>` : '<div class="empty">Чатов нет</div>'}
      </div>
    </div>`;
}

async function renderMessages(panels) {
  const { messages } = await api('/messages');
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Последние сообщения</h2><small>${fmt(messages.length)}</small></div>
      <div class="card-body flush">
        ${messages.length
          ? messages
              .map(
                (m) => `<div class="log-row"><div class="log-dot"></div>
                  <div class="txt"><strong style="font-size:12.5px">${esc(m.author)}</strong>
                  <div style="color:var(--muted);font-size:12.5px;margin-top:2px">${esc(m.text)}</div>
                  <small>${esc(m.roomKind)} · ${esc(m.roomId)}</small></div>
                  <time>${dt(m.createdAt)}</time></div>`,
              )
              .join('')
          : '<div class="empty">Сообщений нет</div>'}
      </div>
    </div>`;
}

async function renderGifts(panels) {
  const { gifts } = await api('/gifts');
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Каталог подарков</h2><button class="mini accent" id="addGift" type="button">+ новый подарок</button></div>
      <div class="card-body">
        <div class="gift-row">
          ${gifts
            .map(
              (g) => `<div class="gift-tile ${g.active ? '' : 'off'}">
                <span class="emoji">${esc(g.emoji)}</span>
                <strong>${esc(g.name)}</strong>
                <small>${esc(g.rarity)} · ${fmt(g.price)} ₽</small>
                <span class="meta">отправлен ${fmt(g.sent)} раз</span>
                <span class="meta">выручка ${fmt(g.revenue)} ₽</span>
                <div class="row-actions" style="margin-top:6px;justify-content:center">
                  <button class="mini" data-toggle="${esc(g.id)}" data-active="${g.active ? 1 : 0}">${g.active ? 'Скрыть' : 'Вернуть'}</button>
                </div>
              </div>`,
            )
            .join('')}
        </div>
      </div>
    </div>`;

  $('addGift').addEventListener('click', () =>
    modal('Новый подарок', 'Формат: Название | эмодзи | цена', async (value) => {
      const [name, emoji, price] = String(value || '').split('|').map((s) => s.trim());
      if (!name) throw new Error('Укажите название');
      await api('/gifts', { method: 'POST', body: { name, emoji: emoji || '🎁', price: Number(price || 50) } });
      toast('Подарок добавлен');
      render(true);
    }, { placeholder: 'Звезда | ⭐ | 90' }),
  );
  panels.querySelectorAll('[data-toggle]').forEach((btn) =>
    btn.addEventListener('click', async () => {
      const active = btn.dataset.active === '1';
      await api(`/gifts/${btn.dataset.toggle}`, { method: 'PATCH', body: { active: !active } });
      toast(active ? 'Подарок скрыт' : 'Подарок возвращён');
      render(true);
    }),
  );
}

async function renderBroadcast(panels) {
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Объявление всем</h2><small>уйдёт в общий чат</small></div>
      <div class="card-body">
        <label class="field"><span>Текст сообщения</span>
          <textarea id="broadcastText" rows="4" placeholder="Привет! Сегодня вечером выйдет обновление…"></textarea></label>
        <button class="cta" id="broadcastSend" type="button" style="width:auto;padding:11px 20px">Отправить всем</button>
      </div>
    </div>`;
  $('broadcastSend').addEventListener('click', async () => {
    const text = $('broadcastText').value.trim();
    if (!text) {
      toast('Введите текст');
      return;
    }
    try {
      await api('/broadcast', { method: 'POST', body: { text } });
      $('broadcastText').value = '';
      toast('Объявление отправлено');
    } catch (error) {
      toast(error.message);
    }
  });
}

async function renderSettings(panels) {
  const { settings } = await api('/overview', {});
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Регистрация</h2></div>
      <div class="card-body">
        <label class="list-row" style="display:flex;align-items:center;justify-content:space-between;padding:0;border:0;font-size:13.5px">
          <div><strong>Открытая регистрация</strong><div class="muted" style="font-size:12px">Новые пользователи могут создавать аккаунты</div></div>
          <span class="switch" style="position:relative;width:42px;height:25px;display:inline-block">
            <input type="checkbox" id="setReg" ${settings.registrationOpen ? 'checked' : ''} style="opacity:0;width:0;height:0">
            <span style="position:absolute;inset:0;border-radius:999px;background:${settings.registrationOpen ? 'linear-gradient(135deg,#6c2ff5,#8c4dff)' : 'rgba(255,255,255,0.13)'};transition:.2s"></span>
          </span>
        </label>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Режим обслуживания</h2></div>
      <div class="card-body">
        <label style="display:flex;align-items:center;justify-content:space-between;font-size:13.5px">
          <div><strong>Только чтение</strong><div class="muted" style="font-size:12px">Новые сообщения временно отключены</div></div>
          <span style="position:relative;width:42px;height:25px;display:inline-block">
            <input type="checkbox" id="setMaint" ${settings.maintenance ? 'checked' : ''} style="opacity:0;width:0;height:0">
            <span style="position:absolute;inset:0;border-radius:999px;background:${settings.maintenance ? 'linear-gradient(135deg,#6c2ff5,#8c4dff)' : 'rgba(255,255,255,0.13)'};transition:.2s"></span>
          </span>
        </label>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Приветствие</h2></div>
      <div class="card-body">
        <label class="field"><span>Текст на главном экране</span>
          <input id="setWelcome" value="${esc(settings.welcome)}" maxlength="300"></label>
        <button class="cta" id="setSave" type="button" style="width:auto;padding:11px 20px">Сохранить</button>
      </div>
    </div>`;

  const save = async (patch) => {
    try {
      await api('/settings', { method: 'PATCH', body: patch });
      toast('Сохранено');
    } catch (error) {
      toast(error.message);
    }
  };
  $('setReg').addEventListener('change', () => save({ registrationOpen: $('setReg').checked }));
  $('setMaint').addEventListener('change', () => save({ maintenance: $('setMaint').checked }));
  $('setSave').addEventListener('click', () => save({ welcome: $('setWelcome').value.trim() }));
}

async function renderEvents(panels) {
  const { events } = await api('/events');
  panels.innerHTML = `
    <div class="card">
      <div class="card-head"><h2>Журнал действий</h2><small>${fmt(events.length)}</small></div>
      <div class="card-body flush">
        ${events.length
          ? events
              .map(
                (e) => `<div class="log-row"><div class="log-dot"></div>
                  <div class="txt"><strong style="font-size:12.5px">${esc(e.action)}</strong>
                  <small>${esc(e.actor || 'система')}${e.detail ? ' · ' + esc(e.detail) : ''}</small></div>
                  <time>${dt(e.createdAt)}</time></div>`,
              )
              .join('')
          : '<div class="empty">Журнал пуст</div>'}
      </div>
    </div>`;
}

function modal(title, desc, onSubmit, { placeholder = '' } = {}) {
  const overlay = mk('div', 'modal');
  overlay.innerHTML = `
    <div class="modal-card">
      <h3>${esc(title)}</h3>
      <p>${esc(desc)}</p>
      <label class="field"><input id="modalInput" placeholder="${esc(placeholder)}"></label>
      <div class="modal-actions">
        <button class="ghost" id="modalCancel" type="button">Отмена</button>
        <button class="cta" id="modalOk" type="button">Подтвердить</button>
      </div>
    </div>`;
  document.body.append(overlay);
  const input = overlay.querySelector('#modalInput');
  input.focus();
  const close = () => overlay.remove();
  overlay.querySelector('#modalCancel').addEventListener('click', close);
  overlay.addEventListener('click', (e) => e.target === overlay && close());
  overlay.querySelector('#modalOk').addEventListener('click', async () => {
    try {
      await onSubmit(input.value);
      close();
    } catch (error) {
      toast(error.message);
    }
  });
  input.addEventListener('keydown', (e) => e.key === 'Enter' && overlay.querySelector('#modalOk').click());
}

boot();


