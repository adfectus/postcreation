<?php
// Inventory barcode scanner (global) - robust lookup parameter handling
$ROOT = dirname(__DIR__);
if (file_exists($ROOT.'/app/bootstrap.php')) {
  require_once $ROOT.'/app/bootstrap.php';
} else {
  if (file_exists($ROOT.'/app/db.php')) require_once $ROOT.'/app/db.php';
  if (file_exists($ROOT.'/app/repo.php')) require_once $ROOT.'/app/repo.php';
}

$cssHref = null;
if (file_exists(__DIR__.'/assets/app.css')) {
  $cssHref = 'assets/app.css';
} elseif (file_exists(__DIR__.'/../public/assets/app.css')) {
  $cssHref = 'assets/app.css';
}

?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Scanner inventaire</title>
  <?php if ($cssHref): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($cssHref) ?>" />
  <?php endif; ?>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial; margin:0; padding:0; background:#f5f7fb;}
    .wrap{max-width:980px; margin:0 auto; padding:16px;}
    .card{background:#fff; border-radius:14px; padding:14px; box-shadow:0 6px 18px rgba(0,0,0,.06); margin-bottom:12px;}
    .row{display:flex; gap:10px; flex-wrap:wrap;}
    .btn{border:0; border-radius:10px; padding:10px 12px; cursor:pointer; font-weight:600;}
    .btn-primary{background:#2563eb; color:#fff;}
    .btn-secondary{background:#0f172a; color:#fff;}
    .btn-light{background:#e2e8f0; color:#0f172a;}
    .muted{color:#64748b; font-size:13px;}
    .danger{color:#b91c1c;}
    input{padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; width:100%;}
    .video-wrap{position:relative; width:100%; aspect-ratio: 4/3; background:#000; border-radius:14px; overflow:hidden;}
    video{width:100%; height:100%; object-fit:cover; display:block;}
    canvas{position:absolute; left:0; top:0; width:100%; height:100%;}
    .grid{display:grid; grid-template-columns: 1fr; gap:10px;}
    @media (min-width:900px){ .grid{grid-template-columns: 1.1fr .9fr;} }
    .k{font-size:12px; color:#64748b;}
    .v{font-weight:700;}
    .thumb{width:86px; height:86px; border-radius:12px; object-fit:cover; border:1px solid #e2e8f0; background:#f1f5f9;}
    table{width:100%; border-collapse:collapse;}
    th,td{padding:8px; border-bottom:1px solid #e2e8f0; vertical-align:top;}
    th{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#475569;}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
          <div style="font-size:18px;font-weight:800;">Scanner inventaire (tous les dossiers)</div>
          <div class="muted">Scan code-barres (1D) ou saisie manuelle. Le bip sonore ne fonctionne qu'après un clic sur “Démarrer la caméra”.</div>
        </div>
        <div class="row">
          <button id="btnStart" class="btn btn-primary">Démarrer la caméra</button>
          <button id="btnStop" class="btn btn-light" disabled>Arrêter</button>
        </div>
      </div>
    </div>

    <div class="grid">
      <div class="card">
        <div class="video-wrap">
          <video id="video" playsinline muted></video>
          <canvas id="overlay"></canvas>
        </div>
        <div class="muted" style="margin-top:10px;">
          <div><strong>Statut :</strong> <span id="status">En attente…</span></div>
          <div id="err" class="danger" style="margin-top:6px; display:none;"></div>
          <div style="margin-top:6px;">
            <span class="k">Code lu</span> : <span id="codeRaw" class="v">—</span>
            <span class="k" style="margin-left:12px;">Normalisé</span> : <span id="codeNorm" class="v">—</span>
          </div>
        </div>
      </div>

      <div>
        <div class="card">
          <div style="font-weight:800; margin-bottom:8px;">Saisie manuelle</div>
          <div class="row">
            <div style="flex:1; min-width:240px;">
              <input id="manual" placeholder="Ex: 12300010001" />
            </div>
            <button id="btnManual" class="btn btn-secondary">Rechercher</button>
          </div>
          <div class="muted" style="margin-top:8px;">Astuce : collez le code tel quel. On normalise automatiquement.</div>
        </div>

        <div class="card" id="resultCard" style="display:none;">
          <div id="resultTitle" style="font-weight:900; font-size:16px; margin-bottom:4px;"></div>
          <div id="resultSub" class="muted" style="margin-bottom:10px;"></div>

          <div style="display:flex; gap:12px; align-items:flex-start;">
            <img id="thumb" class="thumb" alt="Photo" style="display:none;" />
            <div style="flex:1;">
              <table>
                <tbody id="resultTable"></tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card" id="notFoundCard" style="display:none;">
          <div style="font-weight:800;">Non trouvé</div>
          <div class="muted">Aucun matériel n'a été trouvé pour ce code dans l'inventaire global.</div>
        </div>
      </div>
    </div>
  </div>

  <script>
    const statusEl = document.getElementById('status');
    const errEl = document.getElementById('err');
    const codeRawEl = document.getElementById('codeRaw');
    const codeNormEl = document.getElementById('codeNorm');

    const resultCard = document.getElementById('resultCard');
    const notFoundCard = document.getElementById('notFoundCard');
    const resultTitle = document.getElementById('resultTitle');
    const resultSub = document.getElementById('resultSub');
    const resultTable = document.getElementById('resultTable');
    const thumb = document.getElementById('thumb');

    const btnStart = document.getElementById('btnStart');
    const btnStop = document.getElementById('btnStop');
    const btnManual = document.getElementById('btnManual');
    const manualInput = document.getElementById('manual');

    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const ctx = overlay.getContext('2d');

    let stream = null;
    let audioCtx = null;
    let quaggaReady = false;
    let scanning = false;

    function normalizeCode(code) {
      if (!code) return '';
      // Remove spaces, line breaks and most non-printable chars
      const trimmed = String(code).trim();
      // Keep digits only (your inventory codes are numeric)
      const digits = trimmed.replace(/\D+/g, '');
      return digits || trimmed;
    }

    function setError(msg) {
      if (!msg) {
        errEl.style.display = 'none';
        errEl.textContent = '';
        return;
      }
      errEl.style.display = 'block';
      errEl.textContent = msg;
    }

    function beep() {
      try {
        if (!audioCtx) return;
        const o = audioCtx.createOscillator();
        const g = audioCtx.createGain();
        o.type = 'sine';
        o.frequency.value = 900;
        g.gain.value = 0.08;
        o.connect(g);
        g.connect(audioCtx.destination);
        o.start();
        setTimeout(() => { o.stop(); }, 120);
      } catch (e) {}
    }

    function vibrate() {
      try { if (navigator.vibrate) navigator.vibrate(80); } catch(e) {}
    }

    function showFound(payload) {
      notFoundCard.style.display = 'none';
      resultCard.style.display = 'block';

      // Try various response shapes
      const proj = payload.project || payload.case || payload.dossier || payload.project_info || {};
      const item = payload.item || payload.material || payload.inventory || payload.equipment || payload.data || {};

      const owner = proj.owner_name || proj.beneficiary_name || proj.porteur || proj.owner || '';
      const pname = proj.project_name || proj.project || proj.name || '';
      const addr = proj.address || proj.adresse || proj.location || '';

      resultTitle.textContent = (owner && pname) ? `${owner} — ${pname}` : (pname || owner || 'Résultat');
      resultSub.textContent = addr ? addr : '';

      // Photo path
      const photo = item.photo || item.photo_path || item.image || item.image_path || item.picture || item.picture_path || '';
      const photoUrl = makePhotoUrl(photo);
      if (photoUrl) {
        thumb.src = photoUrl;
        thumb.style.display = 'block';
      } else {
        thumb.style.display = 'none';
        thumb.removeAttribute('src');
      }

      // Render fields (best effort)
      const rows = [];
      const pushRow = (k,v) => { if (v === undefined || v === null || String(v).trim()==='') return; rows.push([k,String(v)]); };

      pushRow('Code inventaire', item.inventory_code || item.code || item.barcode || item.serial || payload.code || '');
      pushRow('Désignation', item.name || item.designation || item.label || item.title || '');
      pushRow('Catégorie', item.category || item.type || '');
      pushRow('Quantité', item.qty || item.quantity || '');
      pushRow('Date achat', item.purchase_date || item.date_achat || '');
      pushRow('Fournisseur', item.vendor || item.supplier || item.fournisseur || '');
      pushRow('Prix', item.price || item.cost || item.prix || '');
      pushRow('Localisation', item.location || item.emplacement || '');
      pushRow('Notes', item.notes || item.comment || item.observation || '');

      // Always show raw JSON keys if too empty
      if (rows.length < 2) {
        for (const [k,v] of Object.entries(item)) {
          if (typeof v === 'object') continue;
          pushRow(k, v);
        }
      }

      resultTable.innerHTML = rows.map(r => `<tr><th>${escapeHtml(r[0])}</th><td>${escapeHtml(r[1])}</td></tr>`).join('');
    }

    function showNotFound() {
      resultCard.style.display = 'none';
      notFoundCard.style.display = 'block';
      thumb.style.display = 'none';
      resultTable.innerHTML = '';
      resultTitle.textContent = '';
      resultSub.textContent = '';
    }

    function escapeHtml(s){
      return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[m]));
    }

    function makePhotoUrl(path) {
      if (!path) return '';
      let p = String(path).trim();
      if (!p) return '';
      // Normalize common saved paths
      p = p.replace(/^\.?\/?public\//, '');
      p = p.replace(/^\/?POSTcreation\//i, '');
      if (/^https?:\/\//i.test(p)) return p;
      // Ensure it is relative to /POSTcreation/public/
      if (p.startsWith('/')) return p;
      return p;
    }

    async function lookup(codeRaw) {
      const raw = String(codeRaw || '');
      const norm = normalizeCode(raw);
      codeRawEl.textContent = raw || '—';
      codeNormEl.textContent = norm || '—';

      if (!norm && !raw) return;

      statusEl.textContent = 'Recherche…';
      setError('');

      // IMPORTANT: send multiple parameter keys to match any server-side implementation
      const params = new URLSearchParams();
      params.set('q', norm);
      params.set('code', norm);
      params.set('barcode', norm);
      params.set('raw', raw);
      params.set('q_raw', raw);

      const url = 'inventory_lookup.php?' + params.toString();
      try {
        const res = await fetch(url, { headers: {'Accept':'application/json'} });
        const text = await res.text();
        let data = null;
        try { data = JSON.parse(text); } catch(e) {}

        // Determine found in a tolerant way
        const found = data && (
          data.found === true || data.ok === true || data.exists === true || data.success === true ||
          (data.item || data.material || data.inventory || data.equipment || data.data)
        );

        if (!data) {
          showNotFound();
          setError('Réponse serveur non JSON.');
          statusEl.textContent = 'Erreur.';
          return;
        }

        if (found) {
          showFound(data);
          statusEl.textContent = 'Trouvé.';
          beep();
          vibrate();
        } else {
          showNotFound();
          statusEl.textContent = 'Non trouvé.';
        }
      } catch (e) {
        showNotFound();
        statusEl.textContent = 'Erreur.';
        setError(String(e));
      }
    }

    function drawOverlay(){
      if (!video.videoWidth) return;
      overlay.width = video.videoWidth;
      overlay.height = video.videoHeight;
      ctx.clearRect(0,0,overlay.width,overlay.height);
      // simple aiming box
      const w = overlay.width * 0.75;
      const h = overlay.height * 0.25;
      const x = (overlay.width - w)/2;
      const y = (overlay.height - h)/2;
      ctx.strokeStyle = 'rgba(255,255,255,0.9)';
      ctx.lineWidth = Math.max(3, overlay.width * 0.004);
      ctx.strokeRect(x,y,w,h);
    }

    async function startCamera(){
      setError('');
      statusEl.textContent = 'Démarrage caméra…';

      // unlock audio (required for iOS/Chrome policy)
      try {
        audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
        await audioCtx.resume();
      } catch(e) {}

      // Try getUserMedia
      try {
        const constraints = {
          audio: false,
          video: {
            facingMode: { ideal: 'environment' },
            width: { ideal: 1280 },
            height: { ideal: 720 }
          }
        };
        stream = await navigator.mediaDevices.getUserMedia(constraints);
        video.srcObject = stream;
        await video.play();
        btnStop.disabled = false;
        scanning = true;
        statusEl.textContent = 'Caméra active. Initialisation du scanner…';
        drawOverlay();
        requestAnimationFrame(function tick(){ if (!scanning) return; drawOverlay(); requestAnimationFrame(tick); });
      } catch(e) {
        setError('Impossible de démarrer la caméra : ' + e.message);
        statusEl.textContent = 'Erreur caméra.';
        return;
      }

      // Start scanner using Quagga if BarcodeDetector unsupported
      await ensureQuagga();
      if (!quaggaReady) {
        setError('Scanner non disponible sur ce navigateur. Utilisez la saisie manuelle.');
        statusEl.textContent = 'Scanner indisponible.';
        return;
      }

      try {
        window.Quagga.stop && window.Quagga.stop();
      } catch(e) {}

      const target = document.querySelector('.video-wrap');
      const config = {
        inputStream: {
          type: 'LiveStream',
          target,
          constraints: {
            facingMode: 'environment'
          }
        },
        locate: true,
        numOfWorkers: 0,
        decoder: {
          // Prefer CODE128; keep EAN as fallback
          readers: ['code_128_reader', 'ean_reader', 'ean_8_reader']
        }
      };

      window.Quagga.init(config, (err) => {
        if (err) {
          setError('Quagga init error: ' + err.message);
          statusEl.textContent = 'Erreur scanner.';
          return;
        }
        window.Quagga.start();
        statusEl.textContent = 'Scanner prêt. Visez le code-barres.';
      });

      // Draw detection boxes
      window.Quagga.onProcessed((result) => {
        // Keep our overlay only; Quagga draws its own canvas. Nothing required here.
      });

      window.Quagga.onDetected((result) => {
        const raw = result && result.codeResult ? result.codeResult.code : '';
        if (!raw) return;
        // Avoid repeated detections
        if (window.__lastCode && window.__lastCode === raw) return;
        window.__lastCode = raw;
        lookup(raw);
      });
    }

    function stopCamera(){
      scanning = false;
      statusEl.textContent = 'Arrêt…';
      try { window.Quagga && window.Quagga.stop(); } catch(e) {}
      if (stream) {
        stream.getTracks().forEach(t => t.stop());
        stream = null;
      }
      video.srcObject = null;
      btnStop.disabled = true;
      statusEl.textContent = 'En attente…';
    }

    async function ensureQuagga(){
      if (window.Quagga) { quaggaReady = true; return; }
      statusEl.textContent = 'Chargement du scanner…';
      return new Promise((resolve) => {
        const s = document.createElement('script');
        s.src = 'https://unpkg.com/@ericblade/quagga2/dist/quagga.min.js';
        s.async = true;
        s.onload = () => { quaggaReady = !!window.Quagga; resolve(); };
        s.onerror = () => { quaggaReady = false; resolve(); };
        document.head.appendChild(s);
      });
    }

    btnStart.addEventListener('click', startCamera);
    btnStop.addEventListener('click', stopCamera);
    btnManual.addEventListener('click', () => lookup(manualInput.value));
    manualInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') lookup(manualInput.value); });

    // Hide errors initially
    setError('');
  </script>
</body>
</html>
