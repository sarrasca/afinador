<?php
// Afinador de guitarra — PHP prepara as afinações, o JavaScript ouve o microfone.

function nomeNota(int $midi): string {
    $notas = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    return $notas[$midi % 12] . (intdiv($midi, 12) - 1);
}

// Notas em MIDI, da 6.ª corda (mais grossa) para a 1.ª (mais fina)
$definicoes = [
    'standard' => ['nome' => 'Standard (E A D G B E)', 'midi' => [40, 45, 50, 55, 59, 64]],
    'dropd'    => ['nome' => 'Drop D (D A D G B E)',   'midi' => [38, 45, 50, 55, 59, 64]],
    'meiotom'  => ['nome' => 'Meio tom abaixo (Eb)',   'midi' => [39, 44, 49, 54, 58, 63]],
    'openg'    => ['nome' => 'Open G (D G D G B D)',   'midi' => [38, 43, 50, 55, 59, 62]],
    'dadgad'   => ['nome' => 'DADGAD',                 'midi' => [38, 45, 50, 55, 57, 62]],
];

$afinacoes = [];
foreach ($definicoes as $id => $def) {
    $cordas = [];
    foreach ($def['midi'] as $i => $midi) {
        $cordas[] = ['corda' => 6 - $i, 'nota' => nomeNota($midi), 'midi' => $midi];
    }
    $afinacoes[$id] = ['nome' => $def['nome'], 'cordas' => $cordas];
}

// Lá de referência (ex.: index.php?a4=442), limitado a 430–450 Hz
$a4 = filter_input(INPUT_GET, 'a4', FILTER_VALIDATE_INT, ['options' => ['min_range' => 430, 'max_range' => 450]]) ?: 440;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Afinador de Guitarra</title>
<style>
  :root { --bg:#111418; --card:#1b2027; --txt:#e8ecf1; --mut:#8a94a3; --ok:#2ecc71; --low:#f1c40f; --high:#e67e22; --acc:#4da3ff; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif; background:var(--bg); color:var(--txt);
         display:flex; justify-content:center; min-height:100vh; padding:16px; }
  main { width:100%; max-width:440px; display:flex; flex-direction:column; gap:14px; }
  h1 { font-size:1.3rem; margin:4px 0; text-align:center; }
  .card { background:var(--card); border-radius:16px; padding:16px; }
  .row { display:flex; gap:8px; align-items:center; justify-content:space-between; flex-wrap:wrap; }
  select, button { font:inherit; color:var(--txt); background:#262d36; border:1px solid #333c48; border-radius:10px; padding:10px 12px; }
  button { cursor:pointer; }
  #btnStart { width:100%; background:var(--acc); border:none; color:#fff; font-weight:600; padding:14px; font-size:1.05rem; }
  .gauge { position:relative; height:150px; overflow:hidden; }
  .scale { position:absolute; left:50%; bottom:0; width:280px; height:140px; transform:translateX(-50%);
           border-radius:140px 140px 0 0; border:3px solid #333c48; border-bottom:none; }
  .zone { position:absolute; left:50%; bottom:0; width:2px; height:140px; background:var(--ok); opacity:.6; transform:translateX(-50%); }
  .needle { position:absolute; left:50%; bottom:0; width:4px; height:130px; margin-left:-2px; background:var(--txt);
            border-radius:4px; transform-origin:bottom center; transform:rotate(0deg); transition:transform .12s linear, background .2s; }
  .hub { position:absolute; left:50%; bottom:-10px; width:20px; height:20px; margin-left:-10px; border-radius:50%; background:var(--txt); }
  .lbl { position:absolute; bottom:4px; font-size:.75rem; color:var(--mut); }
  .big { text-align:center; }
  #nota { font-size:3rem; font-weight:700; line-height:1; }
  #cordaInfo { color:var(--mut); margin-top:4px; }
  #freq { color:var(--mut); font-variant-numeric:tabular-nums; }
  #estado { font-size:1.15rem; font-weight:600; margin-top:10px; min-height:1.5em; }
  .strings { display:grid; grid-template-columns:repeat(6,1fr); gap:6px; }
  .str { padding:10px 0; text-align:center; border-radius:10px; background:#262d36; border:2px solid transparent; font-weight:600; }
  .str small { display:block; font-weight:400; color:var(--mut); font-size:.7rem; }
  .str.ativa { border-color:var(--acc); }
  .str.afinada { background:rgba(46,204,113,.18); }
  .mut { color:var(--mut); font-size:.85rem; }
  label { display:flex; gap:6px; align-items:center; }
</style>
</head>
<body>
<main>
  <h1>🎸 Afinador de Guitarra</h1>

  <div class="card">
    <div class="row">
      <select id="afinacao" aria-label="Afinação"></select>
      <label><input type="checkbox" id="auto" checked> Deteção automática</label>
    </div>
    <p class="mut" style="margin:10px 0 0">Lá de referência: <?= $a4 ?> Hz</p>
  </div>

  <button id="btnStart">🎤 Ligar microfone</button>

  <div class="card">
    <div class="gauge">
      <div class="scale"></div>
      <div class="zone"></div>
      <span class="lbl" style="left:12px">♭ −50</span>
      <span class="lbl" style="right:12px">+50 ♯</span>
      <div class="needle" id="needle"></div>
      <div class="hub"></div>
    </div>
    <div class="big">
      <div id="nota">–</div>
      <div id="cordaInfo">Toque uma corda</div>
      <div id="freq">— Hz · — cents</div>
      <div id="estado"></div>
    </div>
  </div>

  <div class="card">
    <div class="strings" id="strings"></div>
    <p class="mut" style="margin:10px 0 0">Toque numa corda para a escolher (desliga a deteção automática) e ouvir a nota de referência.</p>
  </div>
</main>

<script>
const AFINACOES = <?= json_encode($afinacoes, JSON_UNESCAPED_UNICODE) ?>;
const A4 = <?= (int)$a4 ?>;
const TOLERANCIA = 5; // cents considerados "afinado"

const $ = id => document.getElementById(id);
const NOMES = ['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];
const freqDeMidi = m => A4 * Math.pow(2, (m - 69) / 12);
const cents = (f, alvo) => 1200 * Math.log2(f / alvo);

let afinacaoAtual = 'standard', cordaManual = null, audioCtx = null, analyser = null, buf = null, historico = [];
const afinadas = new Set();

// ---------- Interface ----------
const sel = $('afinacao');
for (const [id, a] of Object.entries(AFINACOES)) sel.add(new Option(a.nome, id));
sel.onchange = () => { afinacaoAtual = sel.value; cordaManual = null; afinadas.clear(); desenharCordas(); };
$('auto').onchange = e => { if (e.target.checked) cordaManual = null; desenharCordas(); };

function cordas() { return AFINACOES[afinacaoAtual].cordas; }

function desenharCordas(ativa = null) {
  const box = $('strings'); box.innerHTML = '';
  cordas().forEach((c, i) => {
    const b = document.createElement('button');
    b.className = 'str' + (i === (cordaManual ?? ativa) ? ' ativa' : '') + (afinadas.has(i) ? ' afinada' : '');
    b.innerHTML = `${c.nota.replace(/\d/, '')}<small>${c.corda}.ª</small>`;
    b.onclick = () => { cordaManual = i; $('auto').checked = false; tocarReferencia(freqDeMidi(c.midi)); desenharCordas(); };
    box.appendChild(b);
  });
}
desenharCordas();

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
  if (rms(buf) < 0.01) { historico = []; return; }       // silêncio
  const f = yin(buf, audioCtx.sampleRate);
  if (!f || f < 60 || f > 450) return;

  if (historico.length && Math.abs(cents(f, mediana(historico))) > 100) historico = []; // nova nota
  historico.push(f); if (historico.length > 5) historico.shift();
  mostrar(mediana(historico));
}

function mostrar(f) {
  const lista = cordas();
  let idx = cordaManual;
  if (idx === null) {
    idx = 0;
    lista.forEach((c, i) => { if (Math.abs(cents(f, freqDeMidi(c.midi))) < Math.abs(cents(f, freqDeMidi(lista[idx].midi)))) idx = i; });
  }
  const corda = lista[idx], alvo = freqDeMidi(corda.midi), dc = cents(f, alvo);

  const midiOuvido = Math.round(69 + 12 * Math.log2(f / A4));
  $('nota').textContent = NOMES[((midiOuvido % 12) + 12) % 12];
  $('cordaInfo').textContent = `${corda.corda}.ª corda · alvo ${corda.nota} (${alvo.toFixed(1)} Hz)`;
  $('freq').textContent = `${f.toFixed(1)} Hz · ${dc > 0 ? '+' : ''}${dc.toFixed(0)} cents`;

  const needle = $('needle'), estado = $('estado');
  needle.style.transform = `rotate(${Math.max(-50, Math.min(50, dc)) * 0.9}deg)`;

  if (Math.abs(dc) <= TOLERANCIA) {
    estado.textContent = '✅ Afinada!'; estado.style.color = needle.style.background = 'var(--ok)'; afinadas.add(idx);
  } else if (dc < 0) {
    estado.textContent = Math.abs(dc) > 100 ? '⬆️ Muito baixa — aperte bastante' : '⬆️ Baixa — aperte a cravelha';
    estado.style.color = needle.style.background = 'var(--low)'; afinadas.delete(idx);
  } else {
    estado.textContent = dc > 100 ? '⬇️ Muito alta — alivie bastante' : '⬇️ Alta — alivie a cravelha';
    estado.style.color = needle.style.background = 'var(--high)'; afinadas.delete(idx);
  }
  desenharCordas(idx);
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
    $('btnStart').textContent = '🎤 A ouvir…'; $('btnStart').disabled = true;
    setInterval(analisar, 50);
  } catch (e) {
    alert('Não foi possível aceder ao microfone. A página tem de estar em HTTPS (ou localhost) e é preciso dar permissão.\n\n' + e.message);
  }
};
</script>
</body>
</html>
