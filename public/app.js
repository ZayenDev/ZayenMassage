const API = '/api';
const TOKEN_KEY = 'zayenmassage_token';

const state = {
  token: localStorage.getItem(TOKEN_KEY) || '',
  me: null,
  privacy: null,
  rooms: [],
  activeRoomId: null,
  messages: new Map(),
  filter: 'all',
  search: '',
  typingTimers: new Map(),
  gifts: [],
  es: null,
  regStep: 1,
};

const $ = (id) => document.getElementById(id);
const mk = (tag, cls, text) => {
  const node = document.createElement(tag);
  if (cls) node.className = cls;
  if (text !== undefined) node.textContent = text;
  return node;
};

const ICON = {
  chat: '<path d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3 21l1.9-5.7A8.5 8.5 0 1 1 21 11.5Z"/>',
  mute: '<path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="m22 9-6 6M16 9l6 6"/>',
  call: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2 4.2 2 2 0 0 1 4 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.1a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7A2 2 0 0 1 22 16.9Z"/>',
  gift: '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M3 13h18M12 8v13"/><path d="M12 8S9 3 6.5 4.5 8.5 8 12 8ZM12 8s3-5 5.5-3.5S15.5 8 12 8Z"/>',
  lock: '<rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
  eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
  check: '<path d="m4 12 5 5L20 6"/>',
  key: '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M14 9l2 2"/>',
  logout: '<path d="M15 17l5-5-5-5M20 12H9"/><path d="M13 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7"/>',
  profile: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/>',
  settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1A2 2 0 1 1 6.9 5.2l.1.1A1.7 1.7 0 0 0 9.9 4.1a2 2 0 1 1 4 0A1.7 1.7 0 0 0 16.8 5.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 11a2 2 0 1 1 0 4Z"/>',
  userplus: '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 14 0v1M19 8v6M16 11h6"/>',
  music: '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-5M12 8h.01"/>',
};

const icon = (name) => `<svg viewBox="0 0 24 24">${ICON[name] || ''}</svg>`;

class ApiError extends Error {
  constructor(message, code, status) {
    super(message);
    this.code = code;
    this.status = status;
  }
}

async function api(path, { method = 'GET', body, auth = true } = {}) {
  const headers = {};
  if (body !== undefined) headers['content-type'] = 'application/json; charset=utf-8';
  if (auth && state.token) headers.authorization = `Bearer ${state.token}`;
  let res;
  try {
    res = await fetch(API + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
  } catch {
    throw new ApiError('Нет связи с сервером. Проверьте, что он запущен.', 'network', 0);
  }
  const text = await res.text();
  let data = {};
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      throw new ApiError('Сервер вернул неожиданный ответ', 'bad_response', res.status);
    }
  }
  if (!res.ok) throw new ApiError(data.message || 'Что-то пошло не так', data.error || 'error', res.status);
  return data;
}

function toast(message) {
  const node = mk('div', 'toast', message);
  $('toasts').append(node);
  setTimeout(() => {
    node.style.opacity = '0';
    node.style.transition = '0.2s';
    setTimeout(() => node.remove(), 200);
  }, 2600);
}

const toDate = (iso) => new Date(iso);
const timeShort = (iso) => toDate(iso).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });

function dayLabel(iso) {
  const d = toDate(iso);
  const now = new Date();
  const same = (a, b) => a.toDateString() === b.toDateString();
  if (same(d, now)) return 'Сегодня';
  const y = new Date(now);
  y.setDate(now.getDate() - 1);
  if (same(d, y)) return 'Вчера';
  return d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
}

function since(iso) {
  if (!iso) return '';
  const mins = (Date.now() - toDate(iso).getTime()) / 60000;
  if (mins < 1) return 'только что';
  if (mins < 60) return `${Math.floor(mins)} мин назад`;
  if (mins < 1440) return `${Math.floor(mins / 60)} ч назад`;
  const days = Math.floor(mins / 1440);
  if (days === 1) return 'вчера';
  if (days < 30) return `${days} дн назад`;
  return toDate(iso).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
}

function lastSeenText(user) {
  if (!user) return 'нет в сети';
  if (user.online) return 'в сети';
  if (user.lastSeenHidden || !user.lastSeen) return 'был(а) недавно';
  return `был(а) ${since(user.lastSeen)}`;
}

function shade(hex, amount) {
  const clean = String(hex || '#651fff').replace('#', '');
  const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
  const num = parseInt(full, 16);
  const clamp = (v) => Math.max(0, Math.min(255, v));
  const r = clamp((num >> 16) + amount);
  const g = clamp(((num >> 8) & 0xff) + amount);
  const b = clamp((num & 0xff) + amount);
  return `#${((r << 16) | (g << 8) | b).toString(16).padStart(6, '0')}`;
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function avatarHtml(user, size = '', extraOnline = null) {
  const online = extraOnline ?? user?.online;
  const emoji = user?.avatarEmoji ? `<span class="prof-emoji-badge" style="position:static;width:100%;height:100%;background:none;border:0;font-size:${size === 'lg' ? 40 : 16}px">${escapeHtml(user.avatarEmoji)}</span>` : escapeHtml(user?.initials || '?');
  const bg = `linear-gradient(140deg, ${user?.avatarColor || '#444'}, ${shade(user?.avatarColor || '#444', -38)})`;
  return `<span class="avatar ${size} ${online ? 'online' : ''}" style="background:${bg}">${emoji}</span>`;
}

function paintAvatar(node, user) {
  node.textContent = user?.avatarEmoji || user?.initials || '?';
  node.style.background = `linear-gradient(140deg, ${user?.avatarColor || '#444'}, ${shade(user?.avatarColor || '#444', -38)})`;
  node.classList.toggle('online', Boolean(user?.online));
}

function showAuth() {
  $('authScreen').classList.remove('hidden');
  $('appScreen').classList.add('hidden');
}

function showApp() {
  $('authScreen').classList.add('hidden');
  $('appScreen').classList.remove('hidden');
}

function switchPanel(panel) {
  $('loginPanel').classList.toggle('hidden', panel !== 'login');
  $('registerPanel').classList.toggle('hidden', panel !== 'register');
  $('loginError').textContent = '';
  $('regError').textContent = '';
}

function paintStep() {
  $('stepLabel').textContent = String(state.regStep);
  document.querySelectorAll('.reg[data-step]').forEach((node) => {
    node.classList.toggle('hidden', Number(node.dataset.step) !== state.regStep);
  });
  document.querySelectorAll('.steps i').forEach((dot, i) => dot.classList.toggle('on', i < state.regStep));
  $('regBack').classList.toggle('hidden', state.regStep === 1);
  $('regNext').textContent = state.regStep === 3 ? 'Создать аккаунт' : 'Продолжить';
}

function scorePassword(value) {
  let score = 0;
  if (value.length >= 8) score += 1;
  if (value.length >= 12) score += 1;
  if (/[A-ZА-Я]/.test(value) && /[a-zа-я]/.test(value)) score += 1;
  if (/\d/.test(value)) score += 1;
  if (/[^\w\s]/.test(value)) score += 1;
  return Math.min(4, score);
}

function paintStrength(value) {
  const score = value ? scorePassword(value) : 0;
  const colors = ['', '#f87171', '#fbbf24', '#60a5fa', '#34d399'];
  const labels = ['Пароль должен быть не короче 8 символов', 'Слабый пароль', 'Средний пароль', 'Хороший пароль', 'Сильный пароль'];
  document.querySelectorAll('.strength i').forEach((dot, i) => {
    dot.style.background = i < score ? colors[score] : 'rgba(255,255,255,0.08)';
  });
  $('passHint').textContent = labels[score];
}

async function doLogin() {
  const login = $('loginName').value.trim();
  const password = $('loginPass').value;
  if (!login || !password) {
    $('loginError').textContent = 'Заполните оба поля';
    return;
  }
  const button = $('loginBtn');
  button.disabled = true;
  button.textContent = 'Вход…';
  try {
    const data = await api('/auth/login', { method: 'POST', body: { login, password }, auth: false });
    state.token = data.token;
    localStorage.setItem(TOKEN_KEY, data.token);
    await enterApp();
  } catch (error) {
    $('loginError').textContent = error.message;
  } finally {
    button.disabled = false;
    button.textContent = 'Войти';
  }
}

function validateStep() {
  $('regError').textContent = '';
  if (state.regStep === 1) {
    const email = $('regEmail').value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) return 'Введите корректный email';
    if ($('regPass').value.length < 8) return 'Пароль должен быть не короче 8 символов';
  }
  if (state.regStep === 2) {
    if ($('regName').value.trim().length < 2) return 'Укажите имя (минимум 2 символа)';
    if (!/^[A-Za-z0-9._-]{3,32}$/.test($('regUser').value.trim().replace(/^@/, ''))) {
      return 'Username: 3–32 символа, латиница, цифры, точка, дефис или подчёркивание';
    }
  }
  return '';
}

async function doRegister() {
  if (!$('regAgree').checked) {
    $('regError').textContent = 'Нужно принять правила сервиса';
    return;
  }
  const button = $('regNext');
  button.disabled = true;
  button.textContent = 'Создаём…';
  try {
    const data = await api('/auth/register', {
      method: 'POST',
      auth: false,
      body: {
        email: $('regEmail').value.trim(),
        password: $('regPass').value,
        fullName: $('regName').value.trim(),
        username: $('regUser').value.trim().replace(/^@/, ''),
        bio: $('regBio').value.trim(),
      },
    });
    state.token = data.token;
    localStorage.setItem(TOKEN_KEY, data.token);
    await enterApp();
    toast('Добро пожаловать в ZayenMassage');
  } catch (error) {
    $('regError').textContent = error.message;
    if (['email_invalid', 'password_short', 'email_taken'].includes(error.code)) state.regStep = 1;
    else if (['username_invalid', 'name_invalid', 'username_taken'].includes(error.code)) state.regStep = 2;
    paintStep();
  } finally {
    button.disabled = false;
    paintStep();
  }
}

async function enterApp() {
  const data = await api('/me');
  state.me = data.user;
  state.privacy = data.privacy;
  showApp();
  paintAvatar($('meAvatar'), state.me);
  const catalog = await api('/gifts');
  state.gifts = catalog.gifts;
  await loadRooms();
  startStream();
  const last = localStorage.getItem('zayenmassage_last_room');
  if (last && state.rooms.some((r) => r.id === last)) openRoom(last);
}

async function boot() {
  paintStep();
  if (state.token) {
    try {
      await enterApp();
      return;
    } catch {
      state.token = '';
      localStorage.removeItem(TOKEN_KEY);
    }
  }
  showAuth();
}

async function loadRooms() {
  const data = await api('/rooms');
  state.rooms = data.rooms;
  paintRooms();
}

function paintRooms() {
  const list = $('roomList');
  list.replaceChildren();

  let rooms = [...state.rooms];
  if (state.filter !== 'all') rooms = rooms.filter((r) => r.kind === state.filter);
  if (state.search) {
    const q = state.search.toLowerCase();
    rooms = rooms.filter((r) => r.title.toLowerCase().includes(q) || (r.lastMessage?.text || '').toLowerCase().includes(q));
  }
  const weight = (r) => (r.lastMessage ? toDate(r.lastMessage.createdAt).getTime() : toDate(r.createdAt).getTime());
  rooms.sort((a, b) => weight(b) - weight(a));

  if (!rooms.length) {
    list.append(mk('div', 'empty-list', state.search ? 'Ничего не нашлось' : 'Пока пусто. Нажмите «+», чтобы начать диалог.'));
    return;
  }

  for (const room of rooms) {
    const button = mk('button', `room${room.id === state.activeRoomId ? ' active' : ''}`);
    button.type = 'button';

    const av = mk('span', 'avatar sm');
    paintAvatar(av, {
      initials: room.kind === 'general' ? 'TS' : room.title.split(/\s+/).slice(0, 2).map((p) => p[0]?.toUpperCase() || '').join(''),
      avatarColor: room.avatarColor,
      avatarEmoji: room.avatarEmoji,
      online: room.online,
    });

    const main = mk('div', 'room-main');
    const head = mk('div', 'room-head');
    head.append(mk('strong', '', room.title));
    if (room.lastMessage) head.append(mk('span', 'room-time', timeShort(room.lastMessage.createdAt)));
    const prev = mk('div', 'room-preview');
    prev.append(
      mk(
        'span',
        '',
        room.lastMessage
          ? `${room.lastMessage.senderId === state.me.id ? 'Вы: ' : ''}${room.lastMessage.text}`
          : room.kind === 'general' ? 'Общий чат сервиса' : 'Нет сообщений',
      ),
    );
    main.append(head, prev);
    button.append(av, main);
    button.append(room.unread ? mk('span', 'badge', room.unread > 99 ? '99+' : String(room.unread)) : mk('span'));

    button.addEventListener('click', () => openRoom(room.id));
    list.append(button);
  }
}

const roomById = (id) => state.rooms.find((r) => r.id === id) || null;

async function openRoom(roomId) {
  state.activeRoomId = roomId;
  localStorage.setItem('zayenmassage_last_room', roomId);
  $('chatEmpty').classList.add('hidden');
  $('chatWindow').classList.remove('hidden');
  $('appScreen').dataset.view = 'chat';
  paintRooms();
  paintChatHead(roomById(roomId));
  $('messages').replaceChildren();
  try {
    const data = await api(`/rooms/${roomId}/messages`);
    state.messages.set(roomId, data.messages);
    paintMessages(roomId);
    const room = roomById(roomId);
    if (room) room.unread = 0;
    paintRooms();
    $('composerInput').focus();
  } catch (error) {
    toast(error.message);
  }
}

function paintChatHead(room) {
  if (!room) return;
  paintAvatar($('chatAvatar'), {
    initials: room.title.split(/\s+/).slice(0, 2).map((p) => p[0]?.toUpperCase() || '').join(''),
    avatarColor: room.avatarColor,
    avatarEmoji: room.avatarEmoji,
    online: room.online,
  });
  $('chatTitle').textContent = room.title;
  const status = $('chatStatus');
  if (room.kind === 'general') {
    status.textContent = 'общий чат · все участники';
    status.classList.remove('online');
  } else if (room.kind === 'group') {
    status.textContent = `${room.members.length + 1} участника`;
    status.classList.remove('online');
  } else {
    status.textContent = lastSeenText(room.peer);
    status.classList.toggle('online', Boolean(room.peer?.online));
  }
}

function paintMessages(roomId) {
  const box = $('messages');
  const messages = state.messages.get(roomId) || [];
  const room = roomById(roomId);
  box.replaceChildren();
  if (!messages.length) {
    box.append(mk('div', 'day', 'Сообщений пока нет — напишите первым'));
    return;
  }
  let lastDay = '';
  for (const message of messages) {
    const day = toDate(message.createdAt).toDateString();
    if (day !== lastDay) {
      box.append(mk('div', 'day', dayLabel(message.createdAt)));
      lastDay = day;
    }
    box.append(buildMessage(message, room));
  }
  box.scrollTop = box.scrollHeight;
}

function buildMessage(message, room) {
  const mine = message.senderId === state.me.id;
  const row = mk('div', `msg${mine ? ' out' : ''}`);
  row.dataset.id = message.id;

  if (!mine) {
    const av = mk('span', 'avatar sm');
    paintAvatar(av, message.sender || { initials: '?', avatarColor: '#5C6BC0' });
    row.append(av);
  }

  const bubble = mk('div', 'bubble');
  if (!mine && room?.kind === 'group') bubble.append(mk('span', 'sender-name', message.sender?.fullName || 'Участник'));
  bubble.append(document.createTextNode(message.text));
  const meta = mk('div', 'meta');
  meta.append(mk('span', '', timeShort(message.createdAt)));
  if (mine) meta.append(mk('span', 'tick', message.readAt ? '✓✓' : '✓'));
  bubble.append(meta);

  if (mine) {
    bubble.addEventListener('contextmenu', (event) => {
      event.preventDefault();
      if (confirm('Удалить это сообщение?')) removeMessage(message.id);
    });
  }

  row.append(bubble);
  return row;
}

async function sendMessage(text) {
  const roomId = state.activeRoomId;
  if (!roomId) return;
  try {
    const data = await api(`/rooms/${roomId}/messages`, { method: 'POST', body: { text } });
    appendMessage(roomId, data.message);
  } catch (error) {
    toast(error.message);
  }
}

function appendMessage(roomId, message) {
  const list = state.messages.get(roomId);
  if (!list) return;
  if (list.some((m) => m.id === message.id)) return;
  list.push(message);
  if (roomId === state.activeRoomId) paintMessages(roomId);
  const room = roomById(roomId);
  if (room) {
    room.lastMessage = { text: message.text, senderId: message.senderId, createdAt: message.createdAt };
    if (roomId !== state.activeRoomId && message.senderId !== state.me.id) room.unread = (room.unread || 0) + 1;
    paintRooms();
  }
}

async function removeMessage(id) {
  try {
    await api(`/messages/${id}`, { method: 'DELETE' });
    const list = state.messages.get(state.activeRoomId);
    if (list) {
      state.messages.set(state.activeRoomId, list.filter((m) => m.id !== id));
      paintMessages(state.activeRoomId);
    }
    toast('Сообщение удалено');
  } catch (error) {
    toast(error.message);
  }
}

function startStream() {
  if (state.es) state.es.close();
  const es = new EventSource(`${API}/stream`);
  state.es = es;

  const on = (type, handler) => es.addEventListener(type, (e) => {
    try {
      handler(JSON.parse(e.data));
    } catch {
    }
  });

  on('message', (payload) => appendMessage(payload.roomId || payload.message.roomId, payload.message));

  on('message:deleted', (payload) => {
    const list = state.messages.get(payload.roomId);
    if (list) state.messages.set(payload.roomId, list.filter((m) => m.id !== payload.messageId));
    if (payload.roomId === state.activeRoomId) paintMessages(payload.roomId);
    loadRooms();
  });

  on('read', (payload) => {
    if (payload.roomId !== state.activeRoomId) return;
    const list = state.messages.get(payload.roomId) || [];
    list.forEach((m) => {
      if (m.senderId === state.me.id) m.readAt = m.readAt || new Date().toISOString();
    });
    paintMessages(payload.roomId);
  });

  on('gift', () => {
    toast('Вам подарили подарок');
    loadRooms();
  });

  on('rooms:refresh', () => loadRooms());

  es.onerror = () => {
    es.close();
    setTimeout(() => {
      if (state.token) startStream();
    }, 3000);
  };
}

function openPanel(html) {
  $('detailBody').innerHTML = html;
  $('detailPane').classList.add('open');
}

function closePanel() {
  $('detailPane').classList.remove('open');
}

function giftCards(gifts, empty = 'Подарков пока нет') {
  if (!gifts?.length) return `<div class="empty-list">${empty}</div>`;
  return `<div class="gift-grid">${gifts
    .map(
      (g) => `<div class="gift-card gift-rarity-${escapeHtml(g.rarity)}" title="${escapeHtml(g.name)}">
        <span class="gift-emoji">${escapeHtml(g.emoji)}</span><span>${escapeHtml(g.name)}</span></div>`,
    )
    .join('')}</div>`;
}

function profileHtml(profile, { me = false } = {}) {
  const tags = (profile.tags || []).map((t) => `<span>#${escapeHtml(t)}</span>`).join('');
  const frame = profile.avatarFrame && profile.avatarFrame !== 'none' ? `<span class="frame-ring ${escapeHtml(profile.avatarFrame)}"></span>` : '';
  const actions = me
    ? `<div class="prof-actions">
        <button class="action accent" data-act="edit"><svg viewBox="0 0 24 24">${ICON.profile}</svg>Профиль</button>
        <button class="action" data-act="privacy"><svg viewBox="0 0 24 24">${ICON.lock}</svg>Приватность</button>
        <button class="action" data-act="settings"><svg viewBox="0 0 24 24">${ICON.settings}</svg>Настройки</button>
        <button class="action" data-act="logout"><svg viewBox="0 0 24 24">${ICON.logout}</svg>Выйти</button>
      </div>`
    : `<div class="prof-actions">
        <button class="action" data-act="chat"><svg viewBox="0 0 24 24">${ICON.chat}</svg>Чат</button>
        <button class="action" data-act="mute"><svg viewBox="0 0 24 24">${ICON.mute}</svg>Звук</button>
        <button class="action" data-act="call"><svg viewBox="0 0 24 24">${ICON.call}</svg>Звонок</button>
        <button class="action" data-act="gift"><svg viewBox="0 0 24 24">${ICON.gift}</svg>Подарок</button>
      </div>`;

  return `
    <div class="prof-top">
      <div class="prof-avatar-wrap">
        ${frame}
        <div class="prof-avatar" style="background:linear-gradient(140deg, ${profile.avatarColor}, ${shade(profile.avatarColor, -38)})">
          ${profile.avatarEmoji ? `<span style="font-size:44px">${escapeHtml(profile.avatarEmoji)}</span>` : escapeHtml(profile.initials)}
        </div>
      </div>
      <h2 class="prof-name">${escapeHtml(profile.fullName)}${tags ? ` <span style="font-weight:500;color:#8b8f9a">${tags}</span>` : ''}</h2>
      <div class="prof-status"><span class="dot ${profile.online ? 'on' : ''}"></span>${lastSeenText(profile)}</div>
    </div>
    ${actions}
    ${profile.music ? `<div class="music-line">♫ <b>${escapeHtml(profile.music)}</b></div>` : ''}
    <div class="subs"><b>@${escapeHtml(profile.username)}</b> · ${(profile.followers || 0).toLocaleString('ru-RU')} подписчик${plural((profile.followers || 0), '', 'а', 'ов')}</div>
    ${me ? '' : `<div class="block"><div class="bio">${escapeHtml(profile.bio || 'Пользователь пока ничего о себе не рассказал')}</div></div>`}
    ${profile.giftsHidden ? `<div class="block"><div class="bio muted">Подарки скрыты настройками приватности</div></div>` : ''}
    <div class="tabs" id="profTabs">
      <button class="tab on" data-tab="gifts" type="button">Подарки</button>
      <button class="tab" data-tab="about" type="button">О себе</button>
      <button class="tab" data-tab="info" type="button">Инфо</button>
    </div>
    <div class="tab-body" id="profTabBody"></div>
  `;
}

function plural(n, one, few, many) {
  const mod10 = n % 10;
  const mod100 = n % 100;
  if (mod10 === 1 && mod100 !== 11) return one;
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return few;
  return many;
}

function bindProfileTabs(profile, me) {
  const body = $('profTabBody');
  const render = (tab) => {
    if (tab === 'gifts') {
      body.innerHTML = giftCards(profile.gifts, 'Подарков пока нет');
    } else if (tab === 'about') {
      body.innerHTML = `<div class="block"><div class="bio">${escapeHtml(profile.bio || 'Пользователь пока ничего о себе не рассказал')}</div></div>`;
    } else {
      body.innerHTML = `
        <div class="block">
          <div class="list-row"><div class="list-main">Username<small>@${escapeHtml(profile.username)}</small></div></div>
          <div class="list-row"><div class="list-main">Сообщений<small>${profile.messageCount ?? 0}</small></div></div>
          <div class="list-row"><div class="list-main">С нами с<small>${toDate(profile.createdAt).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' })}</small></div></div>
          ${me ? '' : `<div class="list-row"><div class="list-main">Статус<small>${profile.online ? 'в сети' : lastSeenText(profile)}</small></div></div>`}
        </div>`;
    }
  };
  render('gifts');
  document.querySelectorAll('#profTabs .tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('#profTabs .tab').forEach((t) => t.classList.toggle('on', t === tab));
      render(tab.dataset.tab);
    });
  });
}

async function openMyProfile() {
  const { user } = await api('/me');
  state.me = user;
  openPanel(profileHtml({ ...user, messageCount: user.messageCount ?? null }, { me: true }));
  bindProfileTabs(user, true);
  document.querySelectorAll('#detailBody .action').forEach((btn) => {
    btn.addEventListener('click', () => {
      const act = btn.dataset.act;
      if (act === 'edit') openEditProfile();
      if (act === 'privacy') openPrivacy();
      if (act === 'settings') openSettings();
      if (act === 'logout') logout();
    });
  });
}

async function openPeerProfile(target, roomId) {
  const ref = target?.id || target?.username;
  if (!ref) {
    openMyProfile();
    return;
  }
  try {
    const { profile } = await api(`/users/${encodeURIComponent(ref)}`);
    openPanel(profileHtml(profile));
    bindProfileTabs(profile, false);
    document.querySelectorAll('#detailBody .action').forEach((btn) => {
      btn.addEventListener('click', () => {
        const act = btn.dataset.act;
        if (act === 'chat') {
          closePanel();
          if (roomId) openRoom(roomId);
          else openDirectWith(profile.username);
        }
        if (act === 'mute') toast('Уведомления от @' + profile.username + ' выключены');
        if (act === 'call') toast('Звонки появятся в следующем обновлении');
        if (act === 'gift') openGiftPicker(profile);
      });
    });
  } catch (error) {
    toast(error.message);
  }
}

function openEditProfile() {
  const me = state.me;
  const emojis = ['', '🐱', '🌸', '🦊', '🌙', '💫', '🎧', '🐺', '🍀', '🌈', '⚡️', '🕊'];
  openPanel(`
    <div class="prof-top" style="padding-top:38px"><h2 class="prof-name">Изменить профиль</h2><div class="prof-status">Так вас увидят другие</div></div>
    <div class="block-title">Имя и username</div>
    <div class="block">
      <div class="edit-field"><input id="edFullName" value="${escapeHtml(me.fullName)}" placeholder="Полное имя"></div>
      <div class="edit-field"><input id="edUsername" value="${escapeHtml(me.username)}" placeholder="username"></div>
    </div>
    <div class="block-title">Теги</div>
    <div class="block"><div class="edit-field"><input id="edTags" value="${escapeHtml((me.tags || []).join(' '))}" placeholder="infp zz aesthetic"></div></div>
    <div class="block-title">Статус-музыка</div>
    <div class="block"><div class="edit-field"><input id="edMusic" value="${escapeHtml(me.music || '')}" placeholder="Что вы слушаете"></div></div>
    <div class="block-title">О себе</div>
    <div class="block"><div class="edit-field"><textarea id="edBio" rows="3" maxlength="240">${escapeHtml(me.bio || '')}</textarea></div></div>
    <div class="block-title">Аватар-эмодзи</div>
    <div class="emoji-picker" id="emojiPicker">
      ${emojis.map((e) => `<button type="button" data-emoji="${e}" class="${(me.avatarEmoji || '') === e ? 'on' : ''}">${e || '—'}</button>`).join('')}
    </div>
    <div class="block-title">Рамка аватара</div>
    <div class="frame-picker" id="framePicker">
      ${['none', 'violet', 'gold', 'mint'].map((f) => `<button type="button" data-frame="${f}" class="${(me.avatarFrame || 'none') === f ? 'on' : ''}">${({ none: 'Нет', violet: 'Фиолет', gold: 'Золото', mint: 'Мята' })[f]}</button>`).join('')}
    </div>
    <div class="edit-field"><button class="cta" id="saveProfile" type="button">Сохранить</button></div>
  `);

  let emoji = me.avatarEmoji || '';
  let frame = me.avatarFrame || 'none';
  document.querySelectorAll('#emojiPicker button').forEach((b) => {
    b.addEventListener('click', () => {
      emoji = b.dataset.emoji;
      document.querySelectorAll('#emojiPicker button').forEach((x) => x.classList.toggle('on', x === b));
    });
  });
  document.querySelectorAll('#framePicker button').forEach((b) => {
    b.addEventListener('click', () => {
      frame = b.dataset.frame;
      document.querySelectorAll('#framePicker button').forEach((x) => x.classList.toggle('on', x === b));
    });
  });

  $('saveProfile').addEventListener('click', async () => {
    try {
      const { user } = await api('/me', {
        method: 'PATCH',
        body: {
          fullName: $('edFullName').value.trim(),
          username: $('edUsername').value.trim().replace(/^@/, ''),
          tags: $('edTags').value.trim(),
          music: $('edMusic').value.trim(),
          bio: $('edBio').value.trim(),
          avatarEmoji: emoji,
          avatarFrame: frame,
        },
      });
      state.me = user;
      paintAvatar($('meAvatar'), user);
      toast('Профиль сохранён');
      openMyProfile();
      loadRooms();
    } catch (error) {
      toast(error.message);
    }
  });
}

function openPrivacy() {
  const p = state.privacy;
  openPanel(`
    <div class="prof-top" style="padding-top:40px">
      <div class="prof-avatar" style="margin:0 auto 10px;background:linear-gradient(140deg,#2b3342,#1a212c);display:grid;place-items:center">
        <svg viewBox="0 0 24 24" style="width:34px;height:34px;fill:none;stroke:#b9a5ff;stroke-width:1.8">${ICON.lock}</svg>
      </div>
      <h2 class="prof-name">Конфиденциальность</h2><div class="prof-status">Кто что о вас видит</div>
    </div>
    <div class="block-title">Приватность</div>
    <div class="block">
      <label class="list-row"><span class="list-icon">${icon('eye')}</span>
        <div class="list-main">Последний визит<small>Показывать «был(а) в сети»</small></div>
        <span class="switch"><input type="checkbox" id="pLastSeen" ${p.lastSeenVisible ? 'checked' : ''}><span></span></span></label>
      <label class="list-row"><span class="list-icon">${icon('check')}</span>
        <div class="list-main">Отчёты о прочтении<small>Двойные галочки собеседникам</small></div>
        <span class="switch"><input type="checkbox" id="pRead" ${p.readReceipts ? 'checked' : ''}><span></span></span></label>
      <label class="list-row"><span class="list-icon">${icon('gift')}</span>
        <div class="list-main">Подарки<small>Показывать подарки в профиле</small></div>
        <span class="switch"><input type="checkbox" id="pGifts" ${p.giftsVisible ? 'checked' : ''}><span></span></span></label>
    </div>
    <div class="block-title">Безопасность</div>
    <div class="block">
      <button class="list-row" data-act="password" type="button"><span class="list-icon">${icon('key')}</span>
        <div class="list-main">Сменить пароль<small>Другие сессии выйдут</small></div></button>
    </div>
    <div class="block">
      <button class="list-row danger" data-act="logout" type="button"><span class="list-icon">${icon('logout')}</span>
        <div class="list-main">Выйти из аккаунта</div></button>
    </div>
  `);

  const save = async (patch) => {
    try {
      const data = await api('/me/privacy', { method: 'PATCH', body: patch });
      state.privacy = data.privacy;
    } catch (error) {
      toast(error.message);
    }
  };
  $('pLastSeen').addEventListener('change', () => save({ lastSeenVisible: $('pLastSeen').checked }));
  $('pRead').addEventListener('change', () => save({ readReceipts: $('pRead').checked }));
  $('pGifts').addEventListener('change', () => save({ giftsVisible: $('pGifts').checked }));
  document.querySelectorAll('#detailBody [data-act]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (btn.dataset.act === 'password') openPasswordForm();
      if (btn.dataset.act === 'logout') logout();
    });
  });
}

function openPasswordForm() {
  openPanel(`
    <div class="prof-top" style="padding-top:40px"><h2 class="prof-name">Сменить пароль</h2><div class="prof-status">Минимум 8 символов</div></div>
    <div class="block">
      <div class="edit-field"><input id="pwdCur" type="password" placeholder="Текущий пароль"></div>
      <div class="edit-field"><input id="pwdNew" type="password" placeholder="Новый пароль"></div>
      <div class="edit-field"><button class="cta" id="pwdSave" type="button">Сохранить пароль</button></div>
    </div>
    <div class="edit-field"><button class="ghost wide" id="pwdBack" type="button" style="width:100%">Назад</button></div>
  `);
  $('pwdBack').addEventListener('click', openPrivacy);
  $('pwdSave').addEventListener('click', async () => {
    try {
      await api('/me/password', {
        method: 'POST',
        body: { currentPassword: $('pwdCur').value, newPassword: $('pwdNew').value },
      });
      toast('Пароль обновлён');
      openPrivacy();
    } catch (error) {
      toast(error.message);
    }
  });
}

function openSettings() {
  openPanel(`
    <div class="prof-top" style="padding-top:40px"><h2 class="prof-name">Настройки</h2><div class="prof-status">@${escapeHtml(state.me.username)}</div></div>
    <div class="block-title">Аккаунт</div>
    <div class="block">
      <button class="list-row" data-act="profile" type="button"><span class="list-icon">${icon('profile')}</span>
        <div class="list-main">Профиль<small>Имя, теги, музыка, аватар</small></div></button>
      <button class="list-row" data-act="privacy" type="button"><span class="list-icon">${icon('lock')}</span>
        <div class="list-main">Конфиденциальность<small>Визит, прочтения, подарки</small></div></button>
      <button class="list-row" data-act="password" type="button"><span class="list-icon">${icon('key')}</span>
        <div class="list-main">Пароль<small>Сменить пароль</small></div></button>
    </div>
    <div class="block-title">Данные</div>
    <div class="block">
      <div class="list-row"><span class="list-icon">${icon('info')}</span>
        <div class="list-main">ZayenMassage для веба<small>PHP-версия · всё хранится локально</small></div></div>
    </div>
    <div class="block">
      <button class="list-row danger" data-act="logout" type="button"><span class="list-icon">${icon('logout')}</span>
        <div class="list-main">Выйти из аккаунта</div></button>
    </div>
  `);
  document.querySelectorAll('#detailBody [data-act]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const act = btn.dataset.act;
      if (act === 'profile') openMyProfile();
      if (act === 'privacy') openPrivacy();
      if (act === 'password') openPasswordForm();
      if (act === 'logout') logout();
    });
  });
}

function openContacts() {
  const people = [];
  for (const room of state.rooms) for (const m of room.members) if (!people.some((p) => p.id === m.id)) people.push(m);
  openPanel(`
    <div class="prof-top" style="padding-top:40px"><h2 class="prof-name">Контакты</h2><div class="prof-status">${people.length} человек в чатах</div></div>
    <div class="block">
      ${people.length
        ? people
            .map(
              (p) => `<button class="list-row" data-user="${escapeHtml(p.id)}" type="button">
                ${avatarHtml(p, 'sm')}
                <div class="list-main">${escapeHtml(p.fullName)}<small>@${escapeHtml(p.username)} · ${lastSeenText(p)}</small></div></button>`,
            )
            .join('')
        : '<div class="empty-list">Пока никого нет. Найдите людей через поиск.</div>'}
    </div>
    <div class="edit-field"><button class="cta" id="findPeople" type="button">Найти людей</button></div>
  `);
  document.querySelectorAll('#detailBody [data-user]').forEach((node) => {
    node.addEventListener('click', () => openPeerProfile({ id: node.dataset.user }));
  });
  $('findPeople').addEventListener('click', () => {
    closePanel();
    openNewChat();
  });
}

function openGiftPicker(profile) {
  const sheet = $('giftSheet');
  sheet.innerHTML = `
    <header class="sheet-top"><h3>Подарок для @${escapeHtml(profile.username)}</h3>
      <button class="icon-btn" id="giftClose" type="button"><svg viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
    <div class="gift-preview" id="giftPreview"><span class="gift-emoji">${escapeHtml((state.gifts[0] || {}).emoji || '🎁')}</span></div>
    <div class="gift-sheet-grid" id="giftOptions">
      ${state.gifts
        .map(
          (g, i) => `<button class="gift-option ${i === 0 ? 'on' : ''}" type="button" data-gift="${escapeHtml(g.id)}">
            <span class="gift-emoji">${escapeHtml(g.emoji)}</span>
            <small>${escapeHtml(g.name)}</small>
            <span class="price">${g.price} ₽</span></button>`,
        )
        .join('')}
    </div>
    <label class="field"><span>Пожелание (необязательно)</span>
      <input id="giftNote" type="text" maxlength="140" placeholder="С днём рождения!"></label>
    <label class="list-row" style="border-radius:12px;background:rgba(255,255,255,0.03)">
      <div class="list-main">Анонимно<small>Получатель не увидит отправителя</small></div>
      <span class="switch"><input type="checkbox" id="giftAnon"><span></span></span></label>
    <button class="cta" id="giftSend" type="button" style="margin-top:12px">Отправить подарок</button>
  `;
  $('giftOverlay').classList.remove('hidden');
  let selected = state.gifts[0]?.id || '';
  document.querySelectorAll('#giftOptions button').forEach((b) => {
    b.addEventListener('click', () => {
      selected = b.dataset.gift;
      document.querySelectorAll('#giftOptions button').forEach((x) => x.classList.toggle('on', x === b));
      const gift = state.gifts.find((g) => g.id === selected);
      $('giftPreview').innerHTML = `<span class="gift-emoji">${escapeHtml(gift?.emoji || '🎁')}</span>`;
    });
  });
  $('giftClose').addEventListener('click', closeGift);
  $('giftOverlay').addEventListener('click', (e) => {
    if (e.target === $('giftOverlay')) closeGift();
  });
  $('giftSend').addEventListener('click', async () => {
    try {
      await api(`/gifts/send/${encodeURIComponent(profile.id)}`, {
        method: 'POST',
        body: { giftId: selected, note: $('giftNote').value.trim(), anonymous: $('giftAnon').checked },
      });
      closeGift();
      toast(`Подарок отправлен @${profile.username}`);
      if (state.activeRoomId) loadRooms();
    } catch (error) {
      toast(error.message);
    }
  });
}

function closeGift() {
  $('giftOverlay').classList.add('hidden');
}

function openNewChat() {
  $('newChatOverlay').classList.remove('hidden');
  $('modalSearch').value = '';
  $('modalResults').replaceChildren();
  $('modalError').textContent = '';
  $('groupTitle').value = '';
  $('groupMembers').value = '';
  setTimeout(() => $('modalSearch').focus(), 60);
}

function closeNewChat() {
  $('newChatOverlay').classList.add('hidden');
}

let searchTimer = null;
function debounceSearch(value) {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(async () => {
    const q = value.trim();
    const box = $('modalResults');
    if (!q) {
      box.replaceChildren();
      return;
    }
    try {
      const { users } = await api(`/search?q=${encodeURIComponent(q)}`);
      box.replaceChildren();
      if (!users.length) {
        box.append(mk('div', 'empty-list', 'Никого не нашли'));
        return;
      }
      for (const person of users) {
        const row = mk('button', 'list-row');
        row.type = 'button';
        row.innerHTML = `${avatarHtml(person, 'sm')}<div class="list-main">${escapeHtml(person.fullName)}<small>@${escapeHtml(person.username)} · ${lastSeenText(person)}</small></div>`;
        row.addEventListener('click', () => openDirectWith(person.username));
        box.append(row);
      }
    } catch (error) {
      toast(error.message);
    }
  }, 200);
}

async function openDirectWith(login) {
  try {
    const data = await api('/rooms/direct', { method: 'POST', body: { login } });
    closeNewChat();
    closePanel();
    await loadRooms();
    openRoom(data.room.id);
  } catch (error) {
    toast(error.message);
  }
}

async function createGroup() {
  const title = $('groupTitle').value.trim();
  if (!title) {
    $('modalError').textContent = 'Введите название группы';
    return;
  }
  const members = $('groupMembers').value.split(',').map((s) => s.trim().replace(/^@/, '')).filter(Boolean);
  try {
    const data = await api('/rooms/group', { method: 'POST', body: { title, members } });
    closeNewChat();
    await loadRooms();
    openRoom(data.room.id);
    toast('Группа создана');
  } catch (error) {
    $('modalError').textContent = error.message;
  }
}

async function logout() {
  try {
    await api('/auth/logout', { method: 'POST' });
  } catch {
  }
  if (state.es) state.es.close();
  state.es = null;
  state.token = '';
  state.me = null;
  state.rooms = [];
  state.messages.clear();
  state.activeRoomId = null;
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem('zayenmassage_last_room');
  closePanel();
  $('chatWindow').classList.add('hidden');
  $('chatEmpty').classList.remove('hidden');
  showAuth();
  $('loginPass').value = '';
}

function bind() {
  $('loginBtn').addEventListener('click', doLogin);
  $('loginPass').addEventListener('keydown', (e) => e.key === 'Enter' && doLogin());
  $('loginName').addEventListener('keydown', (e) => e.key === 'Enter' && $('loginPass').focus());
  $('openRegister').addEventListener('click', () => {
    state.regStep = 1;
    switchPanel('register');
    paintStep();
  });
  $('openLogin').addEventListener('click', () => switchPanel('login'));

  $('regNext').addEventListener('click', () => {
    if (state.regStep === 3) {
      doRegister();
      return;
    }
    const problem = validateStep();
    if (problem) {
      $('regError').textContent = problem;
      return;
    }
    state.regStep += 1;
    paintStep();
  });
  $('regBack').addEventListener('click', () => {
    state.regStep = Math.max(1, state.regStep - 1);
    paintStep();
  });
  $('regPass').addEventListener('input', (e) => paintStrength(e.target.value));
  ['regEmail', 'regPass', 'regName', 'regUser'].forEach((id) => {
    $(id).addEventListener('keydown', (e) => e.key === 'Enter' && $('regNext').click());
  });
  document.querySelectorAll('[data-eye]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = $(btn.dataset.eye);
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Скрыть' : 'Показать';
    });
  });

  $('meAvatar').addEventListener('click', openMyProfile);
  $('searchInput').addEventListener('input', (e) => {
    state.search = e.target.value.trim();
    paintRooms();
  });
  $('newChatBtn').addEventListener('click', openNewChat);
  $('closeNewChat').addEventListener('click', closeNewChat);
  $('newChatOverlay').addEventListener('click', (e) => {
    if (e.target === $('newChatOverlay')) closeNewChat();
  });
  $('modalSearch').addEventListener('input', (e) => debounceSearch(e.target.value));
  $('createGroupBtn').addEventListener('click', createGroup);

  $('filters').addEventListener('click', (e) => {
    const chip = e.target.closest('.chip');
    if (!chip) return;
    state.filter = chip.dataset.filter;
    document.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c === chip));
    paintRooms();
  });

  document.querySelectorAll('.nav').forEach((item) => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.nav').forEach((n) => n.classList.toggle('on', n === item));
      const view = item.dataset.view;
      if (view === 'chats') {
        closePanel();
        $('appScreen').dataset.view = state.activeRoomId ? 'chat' : 'list';
      }
      if (view === 'contacts') openContacts();
      if (view === 'settings') openSettings();
    });
  });

  $('closeDetail').addEventListener('click', () => {
    closePanel();
    if (window.matchMedia('(max-width: 820px)').matches) $('appScreen').dataset.view = state.activeRoomId ? 'chat' : 'list';
  });

  $('chatPeer').addEventListener('click', () => {
    const room = roomById(state.activeRoomId);
    if (!room) return;
    if (room.kind === 'general') {
      openPanel(`<div class="prof-top" style="padding-top:40px"><h2 class="prof-name">Общий чат</h2><div class="prof-status">Все участники ZayenMassage</div></div>
        <div class="block">${room.members.length ? room.members.map((m) => `<button class="list-row" data-user="${escapeHtml(m.id)}" type="button">${avatarHtml(m, 'sm')}<div class="list-main">${escapeHtml(m.fullName)}<small>@${escapeHtml(m.username)}</small></div></button>`).join('') : '<div class="empty-list">Пока никого</div>'}</div>`);
      document.querySelectorAll('#detailBody [data-user]').forEach((n) => n.addEventListener('click', () => openPeerProfile({ id: n.dataset.user })));
      return;
    }
    if (room.kind === 'group') {
      openPanel(`<div class="prof-top" style="padding-top:40px"><h2 class="prof-name">${escapeHtml(room.title)}</h2><div class="prof-status">${room.members.length + 1} участников</div></div>
        <div class="block">${room.members.map((m) => `<button class="list-row" data-user="${escapeHtml(m.id)}" type="button">${avatarHtml(m, 'sm')}<div class="list-main">${escapeHtml(m.fullName)}<small>@${escapeHtml(m.username)}</small></div></button>`).join('')}</div>`);
      document.querySelectorAll('#detailBody [data-user]').forEach((n) => n.addEventListener('click', () => openPeerProfile({ id: n.dataset.user })));
      return;
    }
    openPeerProfile(room.peer, room.id);
  });

  $('chatInfoBtn').addEventListener('click', () => {
    const room = roomById(state.activeRoomId);
    if (room?.peer) openPeerProfile(room.peer, room.id);
  });
  $('chatGiftBtn').addEventListener('click', () => {
    const room = roomById(state.activeRoomId);
    if (room?.peer) openGiftPicker(room.peer);
    else toast('Подарки можно дарить в личном диалоге');
  });

  $('backBtn').addEventListener('click', () => {
    $('appScreen').dataset.view = 'list';
    state.activeRoomId = null;
    paintRooms();
  });

  const input = $('composerInput');
  input.addEventListener('input', () => {
    input.style.height = 'auto';
    input.style.height = `${Math.min(input.scrollHeight, 130)}px`;
  });
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      $('composer').requestSubmit();
    }
  });
  $('composer').addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    input.style.height = 'auto';
    await sendMessage(text);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closePanel();
    closeNewChat();
    closeGift();
  });
}

bind();
boot();
