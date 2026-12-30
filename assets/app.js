'use strict';

// Strona tylko pokazuje stan z serwera (api.php) i wysyła komendy graczy oraz polecenia przycisków.

const POLL_MS = 500;
const GLYPHS = { k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟' };
const TEXT_STYLE = '\uFE0E'; // bez tego część systemów rysuje pionka jako emoji
const PIECE_NAMES = { Q: 'queen', R: 'rook', B: 'bishop', N: 'knight', P: 'pawn' };
const LOW_TIME_MS = 20000; // od tej chwili zegar pokazuje dziesiąte sekundy
const COLORS = { white: 'White', black: 'Black' };

const byId = (id) => document.getElementById(id);
const consoles = document.querySelectorAll('.console');
const squares = {}; // "A1" => element pola
// Stały identyfikator karty (przetrwa odświeżenie); po nim serwer rozróżnia komputery.
const clientId = sessionStorage.getItem('client')
  ?? Math.random().toString(36).slice(2).padEnd(12, '0').slice(0, 12);
sessionStorage.setItem('client', clientId);
const API = 'api.php?client=' + clientId;

let shownMoves = null; // liczba ruchów na ekranie; null = jeszcze nic nie narysowano
let shownFen = '';
let current = null; // ostatni stan z serwera; null = brak połączenia
let receivedAt = 0; // kiedy przyszedł ostatni stan; od tej chwili zegar liczy strona
let selection = null; // bierka wybrana myszką, patrz selectPiece()
let wasDragged = false; // przeciągniętej bierki nie animujemy drugi raz

function buildBoard() {
  for (let rank = 8; rank >= 1; rank--) {
    for (let file = 0; file < 8; file++) {
      const letter = 'ABCDEFGH'[file];
      const square = document.createElement('div');
      square.className = 'square ' + ((rank + file) % 2 ? 'dark' : 'light');
      if (file === 0 || file === 7) square.dataset.rank = rank;
      if (rank === 1 || rank === 8) square.dataset.file = letter;
      square.dataset.square = letter + rank;
      squares[letter + rank] = square;
      byId('board').append(square);
    }
  }
}

function createPiece(color, type) {
  const piece = document.createElement('span');
  piece.className = 'piece ' + color;
  piece.dataset.type = type;
  piece.textContent = GLYPHS[type.toLowerCase()] + TEXT_STYLE;
  return piece;
}

function drawPieces(fen) {
  Object.values(squares).forEach((square) => square.replaceChildren());
  fen.split(' ')[0].split('/').forEach((row, i) => {
    let file = 0;
    for (const char of row) {
      if (/\d/.test(char)) {
        file += Number(char);
        continue;
      }
      const color = char === char.toUpperCase() ? 'white' : 'black';
      squares['ABCDEFGH'[file] + (8 - i)].append(createPiece(color, char.toUpperCase()));
      file++;
    }
  });
}

function animateMove(from, to) {
  const piece = squares[to].firstChild;
  if (!piece || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const start = squares[from].getBoundingClientRect();
  const end = squares[to].getBoundingClientRect();
  piece.animate(
    [{ transform: `translate(${start.x - end.x}px, ${start.y - end.y}px)` }, { transform: 'none' }],
    { duration: 300, easing: 'ease-out' },
  );
}

function showBoard(state) {
  if (state.fen === shownFen) return;
  const last = state.moves.at(-1);
  clearSelection();
  drawPieces(state.fen);
  Object.values(squares).forEach((square) => square.classList.remove('last', 'check'));
  if (last) {
    const [from, to] = [last.slice(1, 3), last.slice(3, 5)];
    squares[from].classList.add('last');
    squares[to].classList.add('last');
    if (shownMoves !== null && state.moves.length > shownMoves && !wasDragged) animateMove(from, to);
    wasDragged = false;
  }
  if (state.check) markCheckedKing(state.turn);
  shownFen = state.fen;
  shownMoves = state.moves.length;
}

function markCheckedKing(color) {
  for (const square of Object.values(squares)) {
    const piece = square.firstChild;
    if (piece?.classList.contains(color) && piece.textContent.startsWith(GLYPHS.k)) {
      square.classList.add('check');
    }
  }
}

// Po lewej zbite białe, po prawej zbite czarne.
function showCaptured(captured) {
  for (const [color, types] of Object.entries(captured)) {
    const tray = byId('captured-' + color);
    const label = `Captured ${color} pieces: ${types.map((type) => PIECE_NAMES[type]).join(', ') || 'none'}`;
    if (tray.title === label) continue;
    tray.title = label;
    tray.setAttribute('aria-label', label);
    tray.replaceChildren(...types.map((type) => createPiece(color, type)));
  }
}

function clockText(ms) {
  const pad = (number) => String(number).padStart(2, '0');
  const seconds = Math.floor(ms / 1000);
  if (ms < LOW_TIME_MS) return `0:${pad(seconds)}.${Math.floor(ms / 100) % 10}`;
  const [hours, minutes] = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60];
  return `${hours ? `${hours}:${pad(minutes)}` : minutes}:${pad(seconds % 60)}`;
}

// Między odpowiedziami serwera czas odlicza strona; o końcu czasu decyduje tylko serwer.
function showClocks() {
  if (!current) return;
  const { clock } = current;
  for (const side of Object.keys(COLORS)) {
    const cell = byId('clock-' + side);
    const isRunning = clock?.running === side;
    const left = clock ? Math.max(0, clock[side] - (isRunning ? performance.now() - receivedAt : 0)) : null;
    cell.textContent = left === null ? '–:––' : clockText(left);
    cell.title = left === null ? 'No clock in this game' : `+${clock.increment / 1000} s after each move`;
    cell.classList.toggle('running', isRunning);
    cell.classList.toggle('low', left !== null && left < LOW_TIME_MS);
  }
}

function showMoves(moves) {
  const list = byId('moves');
  if (Number(list.dataset.count) === moves.length) return;
  list.dataset.count = moves.length;
  list.replaceChildren();
  for (let i = 0; i < moves.length; i += 2) {
    const item = document.createElement('li');
    item.textContent = moves.slice(i, i + 2).join('  ');
    list.append(item);
  }
  list.scrollTop = list.scrollHeight;
}

function statusText(state) {
  const turn = `move ${state.move_number}, ${COLORS[state.turn]} to play`;
  switch (state.status) {
    case 'playing': return `Playing: ${turn}${state.check ? ' (check)' : ''}`;
    case 'paused': return `Paused: ${turn}`;
    case 'finished': {
      const winner = state.turn === 'white' ? 'black' : 'white';
      const suffix = ['checkmate', 'timeout'].includes(state.result) ? `, ${COLORS[winner]} wins` : '';
      return `Game over: ${state.result}${suffix}`;
    }
    default: return 'Waiting for White\'s first move';
  }
}

function showConsoles(state) {
  consoles.forEach((form) => {
    const { side } = form.dataset;
    const isActive = state.status === 'playing' || state.status === 'waiting';
    form.classList.toggle('turn', isActive && state.turn === side);
  });
}

function showPlayers(players) {
  for (const [side, player] of Object.entries(players)) {
    const cell = byId('player-' + side);
    cell.classList.toggle('connected', Boolean(player?.connected));
    cell.textContent = player
      ? `${player.address}, ${player.program}${player.connected ? '' : ' (disconnected)'}`
      : 'waiting for the first command';
  }
}

function showControls(state) {
  const pause = byId('pause');
  pause.textContent = state.status === 'paused' ? 'RESUME' : 'PAUSE';
  pause.disabled = !['playing', 'paused'].includes(state.status);
  byId('reset').disabled = false;
}

function show(state) {
  current = state;
  receivedAt = performance.now();
  byId('board').dataset.movable = canMove(state.turn) ? state.turn : '';
  showBoard(state);
  showCaptured(state.captured);
  showClocks();
  showMoves(state.moves);
  showConsoles(state);
  showPlayers(state.players);
  showControls(state);
  byId('status').textContent = statusText(state);
}

function showOffline(message) {
  current = null;
  byId('status').textContent = message;
  document.querySelectorAll('.buttons button').forEach((element) => { element.disabled = true; });
}

async function request(options) {
  let state;
  try {
    const response = await fetch(API, options);
    state = await response.json();
  } catch {
    state = { error: 'No connection to the server.' };
  }
  if (state.moves) show(state);
  else showOffline(state.error);
  return state;
}

function post(data) {
  return request({
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
}

function logReply(side, text) {
  const log = document.querySelector(`#console-${side} .reply`);
  log.textContent += text + '\n';
  log.scrollTop = log.scrollHeight;
}

async function sendCommand(side, command) {
  const state = await post({ side, command });
  logReply(side, `> ${command}\n${state.reply ?? state.error}`);
}

function submitCommand(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const input = form.elements.command;
  sendCommand(form.dataset.side, input.value);
  input.value = '';
  input.focus();
}

// --- Ruch myszką lub palcem: kliknięcie bierki i pola albo przeciągnięcie. ---
// Strona wysyła zwykłą komendę (np. PE2E4), zasady sprawdza tylko serwer.

function isTakenByOther(side) {
  const player = current.players[side];
  return Boolean(player) && !player.you;
}

function canMove(side) {
  return current !== null && ['waiting', 'playing'].includes(current.status)
    && current.turn === side && !isTakenByOther(side);
}

function clearSelection() {
  if (!selection) return;
  selection.piece.classList.remove('dragged');
  selection.piece.style.transform = '';
  Object.values(squares).forEach((square) => square.classList.remove('selected', 'target'));
  selection = null;
}

function selectPiece(square, event) {
  const piece = square.querySelector('.piece');
  if (!piece || !current) return;
  const side = piece.classList.contains('white') ? 'white' : 'black';
  if (!canMove(side)) {
    if (current.turn === side && isTakenByOther(side)) {
      logReply(side, 'Another computer plays this color. To take over, type a command here, e.g. status.');
    }
    return;
  }
  const chosen = {
    piece, side, from: square.dataset.square, targets: [], held: true, moved: false, x: event.clientX, y: event.clientY,
  };
  selection = chosen;
  square.classList.add('selected');
  chosen.ready = loadTargets(chosen);
}

async function loadTargets(chosen) {
  try {
    const state = await (await fetch(`${API}&from=${chosen.from}`)).json();
    if (selection !== chosen) return;
    chosen.targets = state.targets ?? [];
    chosen.targets.forEach((name) => squares[name].classList.add('target'));
  } catch {
    clearSelection();
  }
}

function askPromotion() {
  const dialog = byId('promotion');
  dialog.returnValue = '';
  dialog.showModal();
  return new Promise((resolve) => {
    dialog.addEventListener('close', () => resolve(dialog.returnValue), { once: true });
  });
}

async function moveSelectedTo(to) {
  const chosen = selection;
  const type = chosen.piece.dataset.type;
  chosen.targets = []; // drugie kliknięcie nie wyśle ruchu ponownie
  let promotion = '';
  if (type === 'P' && /[18]$/.test(to)) {
    promotion = await askPromotion();
    if (!promotion || selection !== chosen) {
      clearSelection();
      return;
    }
  }
  wasDragged = chosen.moved;
  await sendCommand(chosen.side, type + chosen.from + to + promotion);
  if (selection === chosen) clearSelection();
}

function onBoardPress(event) {
  const square = event.target.closest('.square');
  if (!square || event.button !== 0 || !event.isPrimary) return;
  if (selection?.targets.includes(square.dataset.square)) {
    moveSelectedTo(square.dataset.square);
    return;
  }
  clearSelection();
  selectPiece(square, event);
}

function onDrag(event) {
  if (!selection?.held) return;
  const [dx, dy] = [event.clientX - selection.x, event.clientY - selection.y];
  if (!selection.moved && Math.hypot(dx, dy) < 6) return; // drżenie ręki przy kliknięciu
  selection.moved = true;
  selection.piece.classList.add('dragged');
  selection.piece.style.transform = `translate(${dx}px, ${dy}px)`;
}

async function onRelease(event) {
  const chosen = selection;
  if (!chosen?.held) return;
  chosen.held = false;
  if (!chosen.moved) return; // samo kliknięcie: bierka zostaje wybrana
  const to = document.elementFromPoint(event.clientX, event.clientY)?.closest('.square')?.dataset.square;
  await chosen.ready;
  if (selection !== chosen) return;
  if (chosen.targets.includes(to)) moveSelectedTo(to);
  else clearSelection();
}

async function poll() {
  await request();
  setTimeout(poll, POLL_MS);
}

document.querySelectorAll('[data-command]').forEach((button) => {
  button.addEventListener('click', () => post({ command: button.dataset.command }));
});
consoles.forEach((form) => form.addEventListener('submit', submitCommand));

// Zamknięta karta od razu oznacza gracza jako rozłączonego.
addEventListener('pagehide', () => navigator.sendBeacon(API, JSON.stringify({ command: 'leave' })));

byId('board').addEventListener('pointerdown', onBoardPress);
addEventListener('pointermove', onDrag);
addEventListener('pointerup', onRelease);
addEventListener('pointercancel', clearSelection);

buildBoard();
setInterval(showClocks, 100);
poll();
