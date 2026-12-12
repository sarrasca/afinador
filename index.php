<?php
// Afinador de guitarra — PHP prepara as cordas, o JavaScript ouve o microfone.

function nomeNota(int $midi): string {
    $notas = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    return $notas[$midi % 12] . (intdiv($midi, 12) - 1);
}

// Afinação standard (E A D G B E), da 6.ª corda (mais grossa) para a 1.ª (mais fina).
// O Drop D só baixa a 6.ª corda de E para D.
$midiStandard = [40, 45, 50, 55, 59, 64];
$midiDropD6   = 38;

$cordas = [];
foreach ($midiStandard as $i => $midi) {
    $cordas[] = ['corda' => 6 - $i, 'nota' => nomeNota($midi), 'midi' => $midi];
}
$cordaDropD = ['corda' => 6, 'nota' => nomeNota($midiDropD6), 'midi' => $midiDropD6];

// Lá de referência (ex.: index.php?a4=442), limitado a 430–450 Hz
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

  #nivel { width:120px; height:4px; border-radius:2px; background:#1c1f26; margin:8px auto 0; overflow:hidden; flex:none; visibility:hidden; }
  #nivelBarra { height:100%; width:0; background:var(--acc); transition:width .08s; }
  #medidor { width:100%; max-width:300px; flex:none; display:block; margin:14px auto 0; }
  #btnStart { display:block; margin:6px auto 0; background:var(--acc); color:#fff; border:none; border-radius:999px;
              padding:14px 26px; font:inherit; font-weight:700; font-size:1.05rem; cursor:pointer; flex:none; }

  #cabeca { width:100%; max-width:360px; display:block; margin:4px auto 0; flex:1 1 0; min-height:0; }
  .lbl { cursor:pointer; }
  .lbl circle { fill:var(--pill); stroke:transparent; stroke-width:3; transition:fill .2s, stroke .2s; }
  .lbl text { fill:var(--txt); font-size:20px; font-weight:600; text-anchor:middle; dominant-baseline:central; pointer-events:none; }
  .lbl.ativa circle { stroke:var(--acc); }
  .lbl.afinada circle { fill:rgba(61,220,151,.22); stroke:var(--ok); }
  .lbl.mudou text { fill:var(--off); }
  .corda { stroke:#c9ced6; transition:stroke .2s; }
  .corda.ativa { stroke:var(--acc); }
  .corda.afinada { stroke:var(--ok); }

  .barra { display:flex; gap:10px; margin-top:12px; flex:none; }
  .pill { background:var(--pill); border-radius:999px; height:58px; display:flex; align-items:center; justify-content:center;
          padding:0 12px; position:relative; min-width:0; gap:8px; font-size:.95rem; white-space:nowrap; }
  .pill select { appearance:none; -webkit-appearance:none; background:transparent; border:none; color:var(--txt);
                 font:inherit; padding-right:16px; cursor:pointer; outline:none; width:100%; min-width:0; }
  .pill select option { background:#1c1f26; }
  .pill.sel::after { content:"▾"; position:absolute; right:12px; color:var(--mut); pointer-events:none; }
  #pTipo { flex:1; }
  .sw { position:relative; width:48px; height:28px; flex:none; }
  .sw input { opacity:0; width:0; height:0; }
  .sw span { position:absolute; inset:0; background:var(--pill2); border-radius:999px; transition:background .2s; cursor:pointer; }
  .sw span::before { content:""; position:absolute; width:22px; height:22px; left:3px; top:3px; border-radius:50%; background:#fff; transition:transform .2s; }
  .sw input:checked + span { background:var(--acc); }
  .sw input:checked + span::before { transform:translateX(20px); }
</style>
</head>
<body>
<main>
  <div id="titulo">Afinador</div>
  <div id="sub">Ligue o microfone para começar</div>
  <div id="nivel" aria-hidden="true"><div id="nivelBarra"></div></div>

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
      <linearGradient id="gEletrica" x1="0" x2="1">
        <stop offset="0" stop-color="#16181d"/><stop offset=".45" stop-color="#2a2e36"/><stop offset="1" stop-color="#111317"/>
      </linearGradient>
      <linearGradient id="gAcustica" x1="0" x2="1">
        <stop offset="0" stop-color="#5a2e17"/><stop offset=".5" stop-color="#8a4a26"/><stop offset="1" stop-color="#55301a"/>
      </linearGradient>
      <linearGradient id="gCromo" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#f4f6f8"/><stop offset=".5" stop-color="#a9b0b9"/><stop offset="1" stop-color="#e3e7eb"/>
      </linearGradient>
      <linearGradient id="gBraco" x1="0" x2="1">
        <stop offset="0" stop-color="#3a2618"/><stop offset=".5" stop-color="#4d3321"/><stop offset="1" stop-color="#36231a"/>
      </linearGradient>
    </defs>
    <rect x="118" y="430" width="64" height="95" fill="url(#gBraco)"/>
    <rect x="118" y="478" width="64" height="3" fill="#b9bec6"/>
    <circle cx="150" cy="503" r="4" fill="#e8e2d0"/>
    <g id="madeira"></g>
    <rect x="117" y="426" width="66" height="8" rx="2" fill="#efe9da"/>
    <g id="carrilhoes"></g>
    <g id="cordas"></g>
    <g id="extras"></g>
    <g id="botoes"></g>
  </svg>

  <div class="barra">
    <div class="pill sel" id="pTipo">
      <select id="tipo" aria-label="Tipo de guitarra">
        <option value="eletrica">Elétrica</option>
        <option value="acustica">Acústica</option>
      </select>
    </div>
    <label class="pill">Drop D <span class="sw"><input type="checkbox" id="dropd"><span></span></span></label>
    <label class="pill">Auto <span class="sw"><input type="checkbox" id="auto" checked><span></span></span></label>
  </div>
</main>

<script>
const CORDAS = <?= json_encode($cordas, JSON_UNESCAPED_UNICODE) ?>;
const CORDA_DROPD = <?= json_encode($cordaDropD, JSON_UNESCAPED_UNICODE) ?>;
const A4 = <?= (int)$a4 ?>;
const TOLERANCIA = 5; // cents considerados "afinado"
const F_MAX = 1400;   // frequência mais alta reconhecida (cobre o 12.º traste e acima)
const LIMIAR = 0.002;  // volume mínimo (depois do ganho) para tentar detetar a nota
// A elétrica desligada do amplificador soa muito baixo: mais ganho e deteção mais tolerante.
const PERFIS = {
  acustica: { ganho: 1,  limiar: 0.002,  yinMax: 0.35, minAmostras: 1 },
  eletrica: { ganho: 25, limiar: 0.0008, yinMax: 0.55, minAmostras: 3 }
};
const perfil = () => PERFIS[tipo];

const $ = id => document.getElementById(id);
const NS = 'http://www.w3.org/2000/svg';
const NOMES = ['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];
const freqDeMidi = m => A4 * Math.pow(2, (m - 69) / 12);
const cents = (f, alvo) => 1200 * Math.log2(f / alvo);

// Preferências guardadas neste browser (se o browser deixar)
const guardar = (k, v) => { try { localStorage.setItem('afinador.' + k, v); } catch (e) {} };
const ler = (k, def) => { try { return localStorage.getItem('afinador.' + k) ?? def; } catch (e) { return def; } };

let tipo = ler('tipo', 'eletrica'), dropD = ler('dropd', '0') === '1';
let cordaManual = null, audioCtx = null, analyser = null, buf = null, ganhoNode = null;
let historico = [], ultimoSom = 0, ativa = null, alvoT = 0.5, atualT = 0.5, fSuave = null, estavaAfinada = false, ultimaNota = null;
const afinadas = new Set();

const cordas = () => dropD ? [CORDA_DROPD, ...CORDAS.slice(1)] : CORDAS;

// ---------- Desenho das cabeças (desenhos originais) ----------
const PESTANA_X = i => 127 + i * 9.2;   // posição de cada corda na pestana (0 = 6.ª corda)

const CABECAS = {
  // 6 carrilhões em linha, todos do lado esquerdo
  eletrica: {
    contorno: 'M120 430 L113 384 C101 300 97 205 104 128 C108 78 138 44 176 50 C206 55 220 82 204 104 C191 121 187 145 191 176 C197 262 188 360 182 430 Z',
    madeira: 'url(#gEletrica)', borda: '#3b414c',
    postes: [392, 337, 282, 227, 172, 117].map(y => ({ x: 126, y, lado: 'e' })),
    extras: g => el('rect', { x: 141, y: 236, width: 18, height: 6, rx: 3, fill: 'url(#gCromo)' }, g) // guia de cordas
  },
  // 3 + 3 carrilhões
  acustica: {
    contorno: 'M118 430 C112 402 104 382 101 352 L93 196 C91 172 102 160 120 158 C136 156 142 174 150 174 C158 174 164 156 180 158 C198 160 209 172 207 196 L199 352 C196 382 188 402 182 430 Z',
    madeira: 'url(#gAcustica)', borda: '#2b1608',
    postes: [
      { x: 116, y: 362, lado: 'e' }, { x: 113, y: 292, lado: 'e' }, { x: 110, y: 222, lado: 'e' },
      { x: 190, y: 222, lado: 'd' }, { x: 187, y: 292, lado: 'd' }, { x: 184, y: 362, lado: 'd' }
    ],
    extras: () => {}
  }
};

function el(tag, attrs, pai) {
  const e = document.createElementNS(NS, tag);
  for (const k in attrs) e.setAttribute(k, attrs[k]);
  if (pai) pai.appendChild(e);
  return e;
}

function desenharCabeca() {
  const cab = CABECAS[tipo];
  const mad = $('madeira'), car = $('carrilhoes'), cor = $('cordas'), ext = $('extras'), bot = $('botoes');
  [mad, car, cor, ext, bot].forEach(g => g.innerHTML = '');
  el('path', { d: cab.contorno, fill: cab.madeira, stroke: cab.borda, 'stroke-width': 2 }, mad);
  cab.extras(ext);

  cordas().forEach((c, i) => {
    const { x, y, lado } = cab.postes[i];
    const esq = lado === 'e';
    // carrilhão: eixo + chave cromada para fora da cabeça
    if (esq) {
      el('rect', { x: 66, y: y - 3, width: x - 66, height: 6, fill: 'url(#gCromo)' }, car);
      el('rect', { x: 52, y: y - 15, width: 22, height: 30, rx: 9, fill: 'url(#gCromo)', stroke: '#8c939c', 'stroke-width': 1 }, car);
    } else {
      el('rect', { x, y: y - 3, width: 234 - x, height: 6, fill: 'url(#gCromo)' }, car);
      el('rect', { x: 226, y: y - 15, width: 22, height: 30, rx: 9, fill: 'url(#gCromo)', stroke: '#8c939c', 'stroke-width': 1 }, car);
    }
    el('circle', { cx: x, cy: y, r: 9, fill: 'url(#gCromo)', stroke: '#6f7680', 'stroke-width': 1 }, car);
    el('circle', { cx: x, cy: y, r: 3.2, fill: '#5e646d' }, car);
    // corda
    const largura = 2.6 - i * 0.32;
    el('line', { x1: PESTANA_X(i), y1: 430, x2: x, y2: y, 'stroke-width': largura, class: 'corda', id: 'c' + i }, cor);
    el('line', { x1: PESTANA_X(i), y1: 430, x2: PESTANA_X(i), y2: 525, 'stroke-width': largura, class: 'corda', id: 'cb' + i }, cor);
    // botão com a nota
    const g = el('g', { class: 'lbl', id: 'b' + i, role: 'button', 'aria-label': `${c.corda}.ª corda ${c.nota}` }, bot);
    const bx = esq ? 28 : 272;
    el('circle', { cx: bx, cy: y, r: 23 }, g);
    el('text', { x: bx, y }, g).textContent = c.nota.replace(/-?\d/, '');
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
    $('b' + i).setAttribute('class', 'lbl' + estado + (dropD && i === 0 ? ' mudou' : ''));
    $('c' + i).setAttribute('class', 'corda' + estado);
    $('cb' + i).setAttribute('class', 'corda' + estado);
  });
}

// ---------- Controlos ----------
$('tipo').value = tipo;
$('tipo').onchange = e => {
  tipo = e.target.value; guardar('tipo', tipo); desenharCabeca();
  if (ganhoNode) ganhoNode.gain.value = perfil().ganho;
};
$('dropd').checked = dropD;
$('dropd').onchange = e => {
  dropD = e.target.checked; guardar('dropd', dropD ? '1' : '0');
  afinadas.delete(0); desenharCabeca();       // só a 6.ª corda muda
};
$('auto').onchange = e => { if (e.target.checked) cordaManual = null; marcar(ativa); };
desenharCabeca();

// ---------- Medidor ----------
function pontoArco(t) {                       // curva quadrática M30 120 Q150 0 270 120
  const u = 1 - t;
  return [u * u * 30 + 2 * u * t * 150 + t * t * 270, u * u * 120 + t * t * 120];
}
function animar() {
  atualT += (alvoT - atualT) * 0.15;
  const [x, y] = pontoArco(atualT);
  $('ind').setAttribute('transform', `translate(${x.toFixed(1)} ${y.toFixed(1)})`);
  if (analyser && ativa !== null && performance.now() - ultimoSom > 1500) repouso();
  requestAnimationFrame(animar);
}
requestAnimationFrame(animar);

function mostrarNivel(n) {
  $('nivelBarra').style.width = Math.min(100, Math.sqrt(n / 0.1) * 100).toFixed(0) + '%';
  if (n >= perfil().limiar && ativa === null) $('sub').textContent = 'A ouvir…';
}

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
  const minTau = Math.floor(sr / F_MAX), maxTau = Math.min(W - 1, Math.floor(sr / 60));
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
  if (tau < 0) {
    let melhor = minTau;
    for (let t = minTau; t <= maxTau; t++) if (c[t] < c[melhor]) melhor = t;
    if (c[melhor] > perfil().yinMax) return null;
    tau = melhor;
  }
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
  const nivel = rms(buf);
  mostrarNivel(nivel);
  if (nivel < perfil().limiar) { historico = []; fSuave = null; return; }
  const f = yin(buf, audioCtx.sampleRate);
  if (!f || f < 60 || f > F_MAX) return;
  let fl = f;
  // referência: leituras recentes, ou a última nota mostrada há menos de 2 s
  const ref = historico.length ? mediana(historico)
            : (ultimaNota && performance.now() - ultimaNota.t < 2000 ? ultimaNota.f : null);
  if (ref) {
    const c = cents(fl, ref);
    // saltos para harmónicos (muito comuns na corda mais grossa): volta à nota fundamental
    if (Math.abs(c - 1200) < 60) fl /= 2;
    else if (Math.abs(c - 1902) < 60) fl /= 3;
    else if (Math.abs(c - 2400) < 60) fl /= 4;
    else if (Math.abs(c + 1200) < 60 && historico.length) {
      // a leitura nova é a oitava de baixo: as anteriores eram o harmónico, corrige-as
      historico = historico.map(x => x / 2); if (fSuave) fSuave /= 2;
    }
    if (historico.length && Math.abs(cents(fl, mediana(historico))) > 100) { historico = []; fSuave = null; }
  }
  const grave = fl < 120;                                // corda mais grossa: mais leituras e mais suavização
  historico.push(fl); while (historico.length > (grave ? 15 : 9)) historico.shift();
  if (historico.length < perfil().minAmostras) return;   // espera por leituras estáveis
  ultimoSom = performance.now();
  const med = mediana(historico);
  const alfa = grave ? 0.12 : 0.3;
  fSuave = fSuave ? fSuave * (1 - alfa) + med * alfa : med;
  ultimaNota = { f: fSuave, t: ultimoSom };
  mostrar(fSuave);
}

// distância em cents a uma nota, ignorando a oitava (−600 a +600)
const semOitava = c => ((c % 1200) + 1800) % 1200 - 600;

function mostrar(f) {
  const lista = cordas();
  const midiOuvido = Math.round(69 + 12 * Math.log2(f / A4));
  const nomeOuvido = NOMES[((midiOuvido % 12) + 12) % 12];
  let idx = cordaManual, dc, texto;

  if (idx !== null) {
    // corda escolhida à mão: compara com a nota dessa corda em qualquer oitava (ex.: 12.º traste)
    dc = semOitava(cents(f, freqDeMidi(lista[idx].midi)));
    texto = `${lista[idx].corda}.ª corda (${lista[idx].nota.replace(/-?\d/, '')})`;
  } else {
    idx = 0;
    lista.forEach((c, i) => { if (Math.abs(cents(f, freqDeMidi(c.midi))) < Math.abs(cents(f, freqDeMidi(lista[idx].midi)))) idx = i; });
    dc = cents(f, freqDeMidi(lista[idx].midi));
    texto = `${lista[idx].corda}.ª corda (${lista[idx].nota.replace(/-?\d/, '')})`;
    if (Math.abs(dc) > 100) {
      // não é nenhuma corda solta (ex.: nota pisada num traste): modo cromático, compara com a nota mais próxima
      idx = -1;
      dc = cents(f, freqDeMidi(midiOuvido));
      texto = `Nota ${nomeOuvido}${Math.floor(midiOuvido / 12) - 1}`;
    }
  }

  if (idx !== ativa) estavaAfinada = false;
  ativa = idx;
  const afinadaAgora = Math.abs(dc) <= (estavaAfinada ? TOLERANCIA + 3 : TOLERANCIA);
  estavaAfinada = afinadaAgora;
  // afinada: o indicador fica exatamente ao centro
  const novoT = afinadaAgora ? 0.5 : 0.5 + Math.max(-50, Math.min(50, dc)) / 100;
  if (afinadaAgora || Math.abs(novoT - alvoT) > 0.02) alvoT = novoT;
  $('indNota').textContent = nomeOuvido;
  $('sub').textContent = `${texto} · ${f.toFixed(1)} Hz · ${dc > 0 ? '+' : ''}${dc.toFixed(0)} cents`;

  if (afinadaAgora) {
    $('titulo').textContent = 'Afinada!'; corIndicador('var(--ok)');
    if (idx >= 0) afinadas.add(idx);
  } else {
    $('titulo').textContent = dc < 0 ? (dc < -100 ? 'Muito baixa · aperte' : 'Aperte ↑') : (dc > 100 ? 'Muito alta · alivie' : 'Alivie ↓');
    corIndicador('var(--off)');
    if (idx >= 0) afinadas.delete(idx);
  }
  marcar(idx);
}

// ---------- Microfone ----------
$('btnStart').onclick = async () => {
  try {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    await audioCtx.resume();
    const stream = await navigator.mediaDevices.getUserMedia({
      audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: true }
    });
    analyser = audioCtx.createAnalyser(); analyser.fftSize = 8192;
    buf = new Float32Array(analyser.fftSize);
    // filtro para a gama da guitarra (corta ruído grave e agudo) + ganho conforme o tipo de guitarra
    const passaAlto = audioCtx.createBiquadFilter(); passaAlto.type = 'highpass'; passaAlto.frequency.value = 60;
    const passaBaixo = audioCtx.createBiquadFilter(); passaBaixo.type = 'lowpass'; passaBaixo.frequency.value = 2000;
    ganhoNode = audioCtx.createGain(); ganhoNode.gain.value = perfil().ganho;
    const compressor = audioCtx.createDynamicsCompressor(); compressor.threshold.value = -20; compressor.ratio.value = 12;
    audioCtx.createMediaStreamSource(stream).connect(passaAlto).connect(passaBaixo).connect(ganhoNode).connect(compressor).connect(analyser);
    $('btnStart').style.display = 'none';
    $('nivel').style.visibility = 'visible';
    repouso();
    setInterval(analisar, 60);
  } catch (e) {
    alert('Não foi possível aceder ao microfone. A página tem de estar em HTTPS (ou localhost) e é preciso dar permissão.\n\n' + e.message);
  }
};
</script>
</body>
</html>
