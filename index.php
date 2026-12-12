<?php
// Afinador de guitarra elétrica — PHP prepara as afinações, o JavaScript ouve o microfone.

function nomeNota(int $midi): string {
    $notas = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    return $notas[$midi % 12] . (intdiv($midi, 12) - 1);
}

// Notas em MIDI, da 6.ª corda (mais grossa) para a 1.ª (mais fina)
$definicoes = [
    'standard' => ['nome' => 'Standard',        'midi' => [40, 45, 50, 55, 59, 64]],
    'dropd'    => ['nome' => 'Drop D',          'midi' => [38, 45, 50, 55, 59, 64]],
    'meiotom'  => ['nome' => 'Meio tom abaixo', 'midi' => [39, 44, 49, 54, 58, 63]],
    'openg'    => ['nome' => 'Open G',          'midi' => [38, 43, 50, 55, 59, 62]],
    'dadgad'   => ['nome' => 'DADGAD',          'midi' => [38, 45, 50, 55, 57, 62]],
];

$afinacoes = [];
foreach ($definicoes as $id => $def) {
    $cordas = [];
    foreach ($def['midi'] as $i => $midi) {
        $cordas[] = ['corda' => 6 - $i, 'nota' => nomeNota($midi), 'midi' => $midi];
    }
    $afinacoes[$id] = ['nome' => $def['nome'], 'cordas' => $cordas];
}

// Lá de referência inicial (ex.: index.php?a4=442), limitado a 430–450 Hz
$a4 = filter_input(INPUT_GET, 'a4', FILTER_VALIDATE_INT, ['options' => ['min_range' => 430, 'max_range' => 450]]) ?: 440;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b0c10">
<title>Afinador de Guitarra</title>
<style>
  :root { --bg:#0b0c10; --pill:#1c1f26; --pill2:#252a33; --txt:#f2f4f7; --mut:#7d8592;
          --ok:#3ddc97; --off:#ffb020; --acc:#5b8cff; }
  * { box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
  html, body { margin:0; height:100%; background:var(--bg); color:var(--txt);
               font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif; }
  main { max-width:460px; margin:0 auto; height:100vh; height:100dvh; display:flex; flex-direction:column;
         padding:max(16px, env(safe-area-inset-top)) 16px max(16px, env(safe-area-inset-bottom)); }

  #titulo { text-align:center; font-size:2.1rem; font-weight:800; letter-spacing:-.02em; margin:12px 0 4px; min-height:2.6rem; }
  #sub { text-align:center; color:var(--mut); min-height:1.3em; font-variant-numeric:tabular-nums; }

  #medidor { width:100%; max-width:300px; flex:none; display:block; margin:14px auto 0; }
  #btnStart { display:block; margin:6px auto 0; background:var(--acc); color:#fff; border:none; border-radius:999px;
              padding:14px 26px; font:inherit; font-weight:700; font-size:1.05rem; cursor:pointer; }

  #cabeca { width:100%; max-width:360px; display:block; margin:4px auto 0; flex:1 1 0; min-height:0; }
  .lbl { cursor:pointer; }
  .lbl circle { fill:var(--pill); stroke:transparent; stroke-width:3; transition:fill .2s, stroke .2s; }
  .lbl text { fill:var(--txt); font-size:20px; font-weight:600; text-anchor:middle; dominant-baseline:central; pointer-events:none; }
  .lbl.ativa circle { stroke:var(--acc); }
  .lbl.afinada circle { fill:rgba(61,220,151,.22); stroke:var(--ok); }
  .corda { stroke:#c9ced6; transition:stroke .2s; }
  .corda.ativa { stroke:var(--acc); }
  .corda.afinada { stroke:var(--ok); }

  .barra { display:flex; gap:10px; margin-top:12px; }
  .pill { background:var(--pill); border-radius:999px; height:58px; display:flex; align-items:center; justify-content:center;
          padding:0 12px; position:relative; min-width:0; }
  .pill select { appearance:none; -webkit-appearance:none; background:transparent; border:none; color:var(--txt);
                 font:inherit; font-size:.95rem; padding-right:16px; cursor:pointer; outline:none; width:100%; min-width:0; text-overflow:ellipsis; }
  .pill select option { background:#1c1f26; }
  .pill.sel::after { content:"▾"; position:absolute; right:12px; color:var(--mut); pointer-events:none; }
  #pAfin { flex:1.3; } #pAuto { flex:none; gap:8px; } #pA4 { flex:1; }
  .sw { position:relative; width:52px; height:30px; flex:none; }
  .sw input { opacity:0; width:0; height:0; }
  .sw span { position:absolute; inset:0; background:var(--pill2); border-radius:999px; transition:background .2s; cursor:pointer; }
  .sw span::before { content:""; position:absolute; width:24px; height:24px; left:3px; top:3px; border-radius:50%; background:#fff; transition:transform .2s; }
  .sw input:checked + span { background:var(--acc); }
  .sw input:checked + span::before { transform:translateX(22px); }
</style>
</head>
<body>
<main>
  <div id="titulo">Afinador</div>
  <div id="sub">Ligue o microfone para começar</div>

  <svg id="medidor" viewBox="0 0 300 150" aria-label="Medidor de afinação">
    <path d="M30 120 Q150 0 270 120" fill="none" stroke="#1c1f26" stroke-width="40" stroke-linecap="round"/>
    <text x="24" y="132" fill="#7d8592" font-size="22" text-anchor="middle">♭</text>
    <text x="276" y="132" fill="#7d8592" font-size="22" text-anchor="middle">♯</text>
    <path d="M150 104 l-11 18 h22 z" fill="#3a404b"/>
    <g id="ind" transform="translate(150 60)">
      <circle r="31" id="indHalo" fill="#7d8592" opacity=".25"/>
      <circle r="22" id="indDot" fill="#7d8592"/>
      <text id="indNota" fill="#0b0c10" font-size="17" font-weight="800" text-anchor="middle" dominant-baseline="central"></text>
    </g>
  </svg>

  <button id="btnStart">🎤 Ligar microfone</button>

  <svg id="cabeca" viewBox="0 0 300 520" aria-label="Cabeça da guitarra">
    <defs>
      <linearGradient id="gCab" x1="0" x2="1">
        <stop offset="0" stop-color="#16181d"/><stop offset=".45" stop-color="#2a2e36"/><stop offset="1" stop-color="#111317"/>
      </linearGradient>
      <linearGradient id="gCromo" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#f4f6f8"/><stop offset=".5" stop-color="#a9b0b9"/><stop offset="1" stop-color="#e3e7eb"/>
      </linearGradient>
      <linearGradient id="gBraco" x1="0" x2="1">
        <stop offset="0" stop-color="#3a2618"/><stop offset=".5" stop-color="#4d3321"/><stop offset="1" stop-color="#36231a"/>
      </linearGradient>
    </defs>
    <!-- braço -->
    <rect x="118" y="430" width="64" height="95" fill="url(#gBraco)"/>
    <rect x="118" y="478" width="64" height="3" fill="#b9bec6"/>
    <circle cx="150" cy="503" r="4" fill="#e8e2d0"/>
    <!-- cabeça (desenho original, 6 carrilhões em linha) -->
    <path d="M120 430 L113 384 C101 300 97 205 104 128 C108 78 138 44 176 50
             C206 55 220 82 204 104 C191 121 187 145 191 176 C197 262 188 360 182 430 Z"
          fill="url(#gCab)" stroke="#3b414c" stroke-width="2"/>
    <!-- pestana -->
    <rect x="117" y="426" width="66" height="8" rx="2" fill="#efe9da"/>
    <g id="carrilhoes"></g>
    <g id="cordas"></g>
    <!-- guia de cordas (B e E agudo) -->
    <rect x="141" y="236" width="18" height="6" rx="3" fill="url(#gCromo)"/>
    <g id="botoes"></g>
  </svg>

  <div class="barra">
    <div class="pill sel" id="pAfin"><select id="afinacao" aria-label="Afinação"></select></div>
    <label class="pill" id="pAuto">Auto
      <span class="sw"><input type="checkbox" id="auto" checked><span></span></span>
    </label>
    <div class="pill sel" id="pA4"><select id="a4" aria-label="Lá de referência"></select></div>
  </div>
</main>

<script>
const AFINACOES = <?= json_encode($afinacoes, JSON_UNESCAPED_UNICODE) ?>;
let A4 = <?= (int)$a4 ?>;
const TOLERANCIA = 5; // cents considerados "afinado"

const $ = id => document.getElementById(id);
const NS = 'http://www.w3.org/2000/svg';
const NOMES = ['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];
const freqDeMidi = m => A4 * Math.pow(2, (m - 69) / 12);
const cents = (f, alvo) => 1200 * Math.log2(f / alvo);

let afinacaoAtual = 'standard', cordaManual = null, audioCtx = null, analyser = null, buf = null;
let historico = [], ultimoSom = 0, ativa = null, alvoT = 0.5, atualT = 0.5;
const afinadas = new Set();

// ---------- Geometria da cabeça ----------
const POSTE_X = 126;
const POSTE_Y = [392, 337, 282, 227, 172, 117];            // 6.ª corda (perto da pestana) → 1.ª
const PESTANA_X = i => 127 + i * 9.2;                       // posição de cada corda na pestana

function el(tag, attrs, pai) {
  const e = document.createElementNS(NS, tag);
  for (const k in attrs) e.setAttribute(k, attrs[k]);
  if (pai) pai.appendChild(e);
  return e;
}

function desenharCabeca() {
  const car = $('carrilhoes'), cor = $('cordas'), bot = $('botoes');
  car.innerHTML = cor.innerHTML = bot.innerHTML = '';
  cordas().forEach((c, i) => {
    const y = POSTE_Y[i];
    // carrilhão: eixo + chave cromada para fora da cabeça
    el('rect', { x: 66, y: y - 3, width: 50, height: 6, fill: 'url(#gCromo)' }, car);
    el('rect', { x: 52, y: y - 15, width: 22, height: 30, rx: 9, fill: 'url(#gCromo)', stroke: '#8c939c', 'stroke-width': 1 }, car);
    el('circle', { cx: POSTE_X, cy: y, r: 9, fill: 'url(#gCromo)', stroke: '#6f7680', 'stroke-width': 1 }, car);
    el('circle', { cx: POSTE_X, cy: y, r: 3.2, fill: '#5e646d' }, car);
    // corda
    const largura = 2.6 - i * 0.32;
    el('line', { x1: PESTANA_X(i), y1: 430, x2: POSTE_X + 2, y2: y, 'stroke-width': largura, class: 'corda', id: 'c' + i }, cor);
    el('line', { x1: PESTANA_X(i), y1: 430, x2: PESTANA_X(i), y2: 525, 'stroke-width': largura, class: 'corda', id: 'cb' + i }, cor);
    // botão com a nota
    const g = el('g', { class: 'lbl', id: 'b' + i, role: 'button', 'aria-label': `${c.corda}.ª corda ${c.nota}` }, bot);
    el('circle', { cx: 28, cy: y, r: 23 }, g);
    el('text', { x: 28, y: y }, g).textContent = c.nota.replace(/-?\d/, '');
    g.addEventListener('click', () => {
      cordaManual = i; $('auto').checked = false;
      tocarReferencia(freqDeMidi(c.midi)); marcar(i);
    });
  });
  marcar(cordaManual ?? ativa);
}

function marcar(idx) {
  cordas().forEach((_, i) => {
    const estado = (i === idx ? ' ativa' : '') + (afinadas.has(i) ? ' afinada' : '');
    $('b' + i).setAttribute('class', 'lbl' + estado);
    $('c' + i).setAttribute('class', 'corda' + estado);
    $('cb' + i).setAttribute('class', 'corda' + estado);
  });
}

// ---------- Controlos ----------
const cordas = () => AFINACOES[afinacaoAtual].cordas;
const sel = $('afinacao');
for (const [id, a] of Object.entries(AFINACOES)) sel.add(new Option(a.nome, id));
sel.onchange = () => { afinacaoAtual = sel.value; cordaManual = null; afinadas.clear(); desenharCabeca(); };
$('auto').onchange = e => { if (e.target.checked) cordaManual = null; marcar(ativa); };
const selA4 = $('a4');
for (let f = 430; f <= 450; f++) selA4.add(new Option(`${f} Hz`, f, f === A4, f === A4));
selA4.onchange = () => { A4 = +selA4.value; afinadas.clear(); marcar(ativa); };
desenharCabeca();

// ---------- Medidor ----------
function pontoArco(t) {                       // curva quadrática M30 120 Q150 0 270 120
  const u = 1 - t;
  return [u * u * 30 + 2 * u * t * 150 + t * t * 270, u * u * 120 + 2 * u * t * 0 + t * t * 120];
}
function animar() {
  atualT += (alvoT - atualT) * 0.25;
  const [x, y] = pontoArco(atualT);
  $('ind').setAttribute('transform', `translate(${x.toFixed(1)} ${y.toFixed(1)})`);
  if (analyser && performance.now() - ultimoSom > 1500) repouso();
  requestAnimationFrame(animar);
}
requestAnimationFrame(animar);

function corIndicador(cor) { $('indDot').setAttribute('fill', cor); $('indHalo').setAttribute('fill', cor); }

function repouso() {
  alvoT = 0.5; corIndicador('#7d8592'); $('indNota').textContent = '';
  $('titulo').textContent = 'Toque uma corda'; $('sub').textContent = ' ';
  ativa = null; marcar(cordaManual);
}

// ---------- Som de referência ----------
function tocarReferencia(freq) {
  if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  const osc = audioCtx.createOscillator(), g = audioCtx.createGain(), t = audioCtx.currentTime;
  osc.type = 'triangle'; osc.frequency.value = freq;
  g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(0.3, t + 0.02); g.gain.exponentialRampToValueAtTime(0.001, t + 1.8);
  osc.connect(g).connect(audioCtx.destination); osc.start(t); osc.stop(t + 1.9);
}

// ---------- Deteção de tom (algoritmo YIN) ----------
function yin(data, sr) {
  const W = Math.floor(data.length / 2);
  const minTau = Math.floor(sr / 450), maxTau = Math.min(W - 1, Math.floor(sr / 60));
  const d = new Float32Array(maxTau + 1);
  for (let tau = 1; tau <= maxTau; tau++) {
    let s = 0;
    for (let i = 0; i < W; i++) { const x = data[i] - data[i + tau]; s += x * x; }
    d[tau] = s;
  }
  const c = new Float32Array(maxTau + 1); c[0] = 1; let soma = 0;
  for (let tau = 1; tau <= maxTau; tau++) { soma += d[tau]; c[tau] = soma ? d[tau] * tau / soma : 1; }
  let tau = -1;
  for (let t = minTau; t <= maxTau; t++) {
    if (c[t] < 0.15) { while (t + 1 <= maxTau && c[t + 1] < c[t]) t++; tau = t; break; }
  }
  if (tau < 0) return null;
  let tauFino = tau;
  if (tau > 1 && tau < maxTau) {
    const s0 = c[tau - 1], s1 = c[tau], s2 = c[tau + 1], den = 2 * (2 * s1 - s2 - s0);
    if (den) tauFino = tau + (s2 - s0) / den;
  }
  return sr / tauFino;
}
function rms(data) { let s = 0; for (const v of data) s += v * v; return Math.sqrt(s / data.length); }
function mediana(a) { const s = [...a].sort((x, y) => x - y); return s[Math.floor(s.length / 2)]; }

// ---------- Ciclo principal ----------
function analisar() {
  analyser.getFloatTimeDomainData(buf);
  if (rms(buf) < 0.01) { historico = []; return; }
  const f = yin(buf, audioCtx.sampleRate);
  if (!f || f < 60 || f > 450) return;
  if (historico.length && Math.abs(cents(f, mediana(historico))) > 100) historico = [];
  historico.push(f); if (historico.length > 5) historico.shift();
  ultimoSom = performance.now();
  mostrar(mediana(historico));
}

function mostrar(f) {
  const lista = cordas();
  let idx = cordaManual;
  if (idx === null) {
    idx = 0;
    lista.forEach((c, i) => { if (Math.abs(cents(f, freqDeMidi(c.midi))) < Math.abs(cents(f, freqDeMidi(lista[idx].midi)))) idx = i; });
  }
  const corda = lista[idx], dc = cents(f, freqDeMidi(corda.midi));
  const midiOuvido = Math.round(69 + 12 * Math.log2(f / A4));

  ativa = idx;
  alvoT = 0.5 + Math.max(-50, Math.min(50, dc)) / 100;
  $('indNota').textContent = NOMES[((midiOuvido % 12) + 12) % 12];
  $('sub').textContent = `${corda.corda}.ª corda · ${f.toFixed(1)} Hz · ${dc > 0 ? '+' : ''}${dc.toFixed(0)} cents`;

  if (Math.abs(dc) <= TOLERANCIA) {
    $('titulo').textContent = 'Afinada!'; corIndicador('var(--ok)'); afinadas.add(idx);
  } else {
    $('titulo').textContent = dc < 0 ? (dc < -100 ? 'Muito baixa · aperte' : 'Aperte ↑') : (dc > 100 ? 'Muito alta · alivie' : 'Alivie ↓');
    corIndicador('var(--off)'); afinadas.delete(idx);
  }
  marcar(idx);
}

// ---------- Microfone ----------
$('btnStart').onclick = async () => {
  try {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    await audioCtx.resume();
    const stream = await navigator.mediaDevices.getUserMedia({
      audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false }
    });
    analyser = audioCtx.createAnalyser(); analyser.fftSize = 4096;
    buf = new Float32Array(analyser.fftSize);
    audioCtx.createMediaStreamSource(stream).connect(analyser);
    $('btnStart').style.display = 'none';
    repouso();
    setInterval(analisar, 50);
  } catch (e) {
    alert('Não foi possível aceder ao microfone. A página tem de estar em HTTPS (ou localhost) e é preciso dar permissão.\n\n' + e.message);
  }
};
</script>
</body>
</html>
