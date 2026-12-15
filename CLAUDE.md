# Afinador de guitarra — contexto do projeto

Afinador de guitarra para o browser (sobretudo telemóvel). Ouve o microfone, identifica a corda e diz se tem de apertar ou aliviar.

- Repositório: `sarrasca/afinador` (público)
- Site publicado (GitHub Pages, branch `main`, pasta raiz): https://sarrasca.github.io/afinador/
- Idioma da interface e do código: português de Portugal.

## Ficheiros

- `index.php` — a fonte. O PHP só prepara os dados das cordas (notas em MIDI) e o Lá de referência (`?a4=`, 430–450, por defeito 440). Toda a deteção de som é JavaScript no browser.
- `index.html` — cópia estática gerada a partir do `index.php`, para o GitHub Pages (que não corre PHP).
- `README.md` — instruções curtas para correr.

**Regra:** editar sempre o `index.php` e depois regenerar o HTML antes de fazer commit:

```bash
php index.php > index.html
```

## Como testar

- No PC: `php -S localhost:8000` e abrir http://localhost:8000
- No Codespace: `php -S 0.0.0.0:8000` e abrir o link da porta 8000 (separador Ports).
- Online: depois do push para `main`, o Pages atualiza em 1–2 minutos.
- O microfone só funciona em HTTPS ou localhost.

## Layout (desenho original, não copiar apps existentes)

- Topo: título grande ("Toque uma corda", "Aperte ↑", "Alivie ↓", "Afinada!") e linha pequena com corda, Hz e cents.
- Barra de nível do microfone (azul) por baixo do texto.
- Medidor em arco (SVG) com bola que mostra a nota; laranja = desafinada, verde = afinada; ♭ à esquerda, ♯ à direita.
- Cabeça da guitarra (SVG) com botões das notas junto aos carrilhões. Tocar num botão escolhe essa corda (desliga o Auto) e toca a nota de referência.
- Barra inferior: tipo de guitarra (Elétrica/Acústica), interruptor Drop D, interruptor Auto.
- As escolhas (tipo e Drop D) ficam guardadas em `localStorage`.

## Decisões tomadas com o utilizador

- **Elétrica vs acústica:** muda só o desenho da cabeça (elétrica: 6 carrilhões em linha; acústica: 3+3) e o perfil de sensibilidade. As notas são as mesmas.
- **Afinação:** por defeito standard E A D G B E. O **Drop D** só muda a 6.ª corda de E para D (letra fica laranja). Outras afinações e o seletor de Lá foram retirados para simplificar.
- **Sensibilidade (perfis em `PERFIS`):**
  - acústica: ganho 1, limiar 0.002, yinMax 0.35, 1 leitura mínima;
  - elétrica (pensada para guitarra **sem amplificador**): ganho 25, limiar 0.0008, yinMax 0.55, 3 leituras mínimas.
  - Cadeia de áudio: passa-alto 60 Hz → passa-baixo 2000 Hz → ganho → compressor → analisador (fftSize 8192). `autoGainControl` ligado, `noiseSuppression` e `echoCancellation` desligados.
- **Deteção:** algoritmo YIN, gama 60–1400 Hz (`F_MAX`), para apanhar o 12.º traste.
- **Auto:** escolhe a corda mais próxima; se a nota estiver a mais de 100 cents de qualquer corda solta, passa a modo cromático ("Nota E3").
- **Corda escolhida à mão:** compara com a nota dessa corda em qualquer oitava (serve para verificar a entoação no 12.º traste).
- **Afinada:** entra a ±5 cents, só sai a mais de ±8 (histerese); quando afinada, a bola fica exatamente ao centro.
- **Corda grave (E):** os microfones de telemóvel captam mal a fundamental, por isso há correção de harmónicos (2×, 3×, 4× e oitava abaixo), memória da última nota durante 2 s, mais leituras (15) e suavização mais lenta abaixo de 120 Hz.

## Pendente

- O utilizador diz que a **corda E grave ainda oscila muito** numa guitarra elétrica real (testes com som simulado ficam estáveis). Falta saber quanto variam os cents e se a nota/legenda alterna. Pedir um vídeo do ecrã se possível.

## Notas para trabalhar com o utilizador

- Fala português de Portugal e trabalha muitas vezes pelo telemóvel: dar passos curtos e concretos.
- Os outros repositórios do utilizador são privados; só o `afinador` é público (pedido dele). Nunca tornar públicos outros repositórios sem pedido explícito.
- O Claude não consegue mudar definições do GitHub (visibilidade, Pages, criar repositórios); só enviar ficheiros.
