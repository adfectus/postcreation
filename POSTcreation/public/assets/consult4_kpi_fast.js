/**
 * Consulting 4 KPI Live Calculator (FAST)
 * - No polling (no setInterval)
 * - Debounced input listeners
 * - Injects a KPI panel if none exists
 * - Writes KPI results into hidden inputs if present (kpi_* and kpi_auto)
 *
 * Works best when form inputs have names like:
 * ca_mensuel, ca_journalier, jours_ouvres_mois,
 * cv_percent, cv_montant, cv_matieres, cv_emballage, cv_transport, cv_commissions,
 * cf_loyer, cf_salaires, cf_eau_elec, cf_internet, cf_autres,
 * tresorerie, creances_clients, stock_valeur, dettes_fournisseurs
 */
(() => {
  const qs = (sel, root=document) => root.querySelector(sel);
  const qsa = (sel, root=document) => Array.from(root.querySelectorAll(sel));
  const byName = (name) => qs(`[name="${CSS.escape(name)}"]`);

  // Only run on lvl=4 pages if there's a hint in URL
  const url = new URL(window.location.href);
  const lvl = url.searchParams.get('lvl');
  if (lvl && String(lvl) !== '4') return;

  const form = qs('form');
  if (!form) return;

  // Debounce helper
  const debounce = (fn, wait=120) => {
    let t = null;
    return (...args) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...args), wait);
    };
  };

  // Parse number helper (accept comma)
  const num = (v) => {
    if (v == null) return 0;
    const s = String(v).replace(/\s+/g,'').replace(',', '.');
    const n = parseFloat(s);
    return Number.isFinite(n) ? n : 0;
  };

  const clamp = (x, a, b) => Math.min(b, Math.max(a, x));

  // Find or create KPI panel
  let panel = qs('#kpiPanelFast');
  if (!panel) {
    panel = document.createElement('div');
    panel.id = 'kpiPanelFast';
    panel.style.cssText = `
      margin:16px 0; padding:14px 16px; border:1px solid rgba(0,0,0,.08);
      border-radius:14px; background:#fff;
      box-shadow:0 6px 16px rgba(0,0,0,.05);
    `;
    panel.innerHTML = `
      <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">
        <div style="font-weight:700;font-size:16px">KPIs calculés automatiquement</div>
        <div id="kpiAutoNote" style="font-weight:700"></div>
      </div>
      <div style="margin-top:10px;overflow:auto">
        <table style="width:100%;border-collapse:collapse;font-size:14px">
          <tbody id="kpiRows">
            ${[
              ['MCV (MAD)','kpi_mcv'],
              ['Taux MCV (%)','kpi_mcv_rate'],
              ['Résultat exploitation (MAD)','kpi_rex'],
              ['Marge nette (%)','kpi_net_margin'],
              ['Point mort CA (MAD/mois)','kpi_break_even_ca'],
              ['Point mort (jours)','kpi_break_even_days'],
              ['Runway trésorerie (mois)','kpi_runway_months'],
              ['BFR simplifié (MAD)','kpi_bfr'],
            ].map(([label,key])=>`
              <tr>
                <td style="padding:8px 6px;border-bottom:1px solid rgba(0,0,0,.06)">${label}</td>
                <td style="padding:8px 6px;border-bottom:1px solid rgba(0,0,0,.06);text-align:right;font-weight:700" data-kpi="${key}">–</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
      <div style="margin-top:8px;color:#666;font-size:12px">
        Remarque: ces KPI sont indicatifs et dépendent de la qualité des données saisies.
      </div>
    `;
    // Insert near the top of form (after first fieldset if any)
    const firstBlock = qs('fieldset, .card, .section, .container', form) || form.firstElementChild;
    if (firstBlock && firstBlock.parentNode === form) {
      firstBlock.insertAdjacentElement('afterend', panel);
    } else {
      form.insertAdjacentElement('afterbegin', panel);
    }
  }

  const out = (key, value, fmt='num') => {
    const cell = qs(`[data-kpi="${key}"]`, panel);
    if (!cell) return;
    if (value == null || !Number.isFinite(value)) { cell.textContent = '–'; return; }
    const v = value;
    if (fmt === 'pct') cell.textContent = `${v.toFixed(1)}%`;
    else if (fmt === 'days') cell.textContent = `${Math.round(v)}`;
    else cell.textContent = `${Math.round(v).toLocaleString('fr-FR')}`;
  };

  const setHidden = (name, value) => {
    const el = byName(name);
    if (!el) return;
    // Don't overwrite user editable selects except kpi_auto
    if (el.tagName === 'SELECT' || el.type === 'text' || el.type === 'number' || el.type === 'hidden') {
      el.value = String(value);
    }
  };

  const compute = () => {
    const caMensuel = num(byName('ca_mensuel')?.value) || 0;
    const caJournalier = num(byName('ca_journalier')?.value) || 0;
    const joursOuvres = Math.max(0, Math.round(num(byName('jours_ouvres_mois')?.value)));
    const ca = caMensuel || (caJournalier * (joursOuvres || 0));

    // Variable costs: prefer percent, else amount, else detailed sum
    const cvPct = num(byName('cv_percent')?.value);
    const cvMontant = num(byName('cv_montant')?.value);
    const cvDetails = ['cv_matieres','cv_emballage','cv_transport','cv_commissions'].reduce((s,k)=>s+num(byName(k)?.value),0);

    let cv = 0;
    if (cvPct > 0 && ca > 0) cv = ca * (cvPct/100);
    else if (cvMontant > 0) cv = cvMontant;
    else cv = cvDetails;

    // Fixed costs
    const cf = ['cf_loyer','cf_salaires','cf_eau_elec','cf_internet','cf_autres'].reduce((s,k)=>s+num(byName(k)?.value),0);

    // Treasury and working capital
    const tres = num(byName('tresorerie')?.value);
    const creances = num(byName('creances_clients')?.value);
    const stock = num(byName('stock_valeur')?.value);
    const dettes = num(byName('dettes_fournisseurs')?.value);

    const mcv = ca - cv;
    const mcvRate = (ca > 0) ? (mcv / ca * 100) : NaN;
    const rex = mcv - cf;
    const netMargin = (ca > 0) ? (rex / ca * 100) : NaN;

    const tauxMCV = (ca > 0) ? (mcv / ca) : 0;
    const breakEvenCA = (tauxMCV > 0) ? (cf / tauxMCV) : NaN;

    // break-even days based on ca/jour (prefer caJournalier; else ca/joursOuvres)
    const caJour = caJournalier || ((joursOuvres > 0) ? (ca / joursOuvres) : 0);
    const breakEvenDays = (caJour > 0 && Number.isFinite(breakEvenCA)) ? (breakEvenCA / caJour) : NaN;

    const runwayMonths = (cf > 0) ? (tres / cf) : NaN;
    const bfr = (creances + stock) - dettes;

    out('kpi_mcv', mcv, 'num');
    out('kpi_mcv_rate', mcvRate, 'pct');
    out('kpi_rex', rex, 'num');
    out('kpi_net_margin', netMargin, 'pct');
    out('kpi_break_even_ca', breakEvenCA, 'num');
    out('kpi_break_even_days', breakEvenDays, 'days');
    out('kpi_runway_months', runwayMonths, 'days');
    out('kpi_bfr', bfr, 'num');

    // Save into hidden fields if exist
    setHidden('kpi_mcv', Math.round(mcv));
    setHidden('kpi_mcv_rate', Number.isFinite(mcvRate) ? mcvRate.toFixed(2) : '');
    setHidden('kpi_rex', Math.round(rex));
    setHidden('kpi_net_margin', Number.isFinite(netMargin) ? netMargin.toFixed(2) : '');
    setHidden('kpi_break_even_ca', Number.isFinite(breakEvenCA) ? Math.round(breakEvenCA) : '');
    setHidden('kpi_break_even_days', Number.isFinite(breakEvenDays) ? Math.round(breakEvenDays) : '');
    setHidden('kpi_runway_months', Number.isFinite(runwayMonths) ? runwayMonths.toFixed(2) : '');
    setHidden('kpi_bfr', Math.round(bfr));

    // KPI auto note (0..4)
    // Scoring heuristic:
    // - MCV rate: >=40% => 4, 25-40 =>3, 15-25 =>2, 5-15 =>1, <5 =>0
    // - Net margin: >=15 =>4, 8-15 =>3, 3-8 =>2, 0-3 =>1, <0 =>0
    // - Runway: >=3 =>4, 2-3 =>3, 1-2 =>2, 0.5-1 =>1, <0.5 =>0
    // - Break-even days: <=20 =>4, 21-35 =>3, 36-60 =>2, 61-90 =>1, >90 =>0
    const scoreMCV = (() => {
      if (!Number.isFinite(mcvRate)) return 0;
      if (mcvRate >= 40) return 4;
      if (mcvRate >= 25) return 3;
      if (mcvRate >= 15) return 2;
      if (mcvRate >= 5) return 1;
      return 0;
    })();
    const scoreNM = (() => {
      if (!Number.isFinite(netMargin)) return 0;
      if (netMargin >= 15) return 4;
      if (netMargin >= 8) return 3;
      if (netMargin >= 3) return 2;
      if (netMargin >= 0) return 1;
      return 0;
    })();
    const scoreRun = (() => {
      if (!Number.isFinite(runwayMonths)) return 0;
      if (runwayMonths >= 3) return 4;
      if (runwayMonths >= 2) return 3;
      if (runwayMonths >= 1) return 2;
      if (runwayMonths >= 0.5) return 1;
      return 0;
    })();
    const scoreBE = (() => {
      if (!Number.isFinite(breakEvenDays)) return 0;
      if (breakEvenDays <= 20) return 4;
      if (breakEvenDays <= 35) return 3;
      if (breakEvenDays <= 60) return 2;
      if (breakEvenDays <= 90) return 1;
      return 0;
    })();

    // Weighted average (0..4)
    const weights = {mcv: 0.30, nm: 0.25, run: 0.25, be: 0.20};
    const autoScore = (scoreMCV*weights.mcv + scoreNM*weights.nm + scoreRun*weights.run + scoreBE*weights.be);
    const autoScoreRound = Math.round(autoScore * 10) / 10;

    const noteEl = qs('#kpiAutoNote', panel);
    if (noteEl) {
      const color = autoScoreRound >= 3 ? '#15803d' : (autoScoreRound >= 2 ? '#b45309' : '#b91c1c');
      noteEl.innerHTML = `<span style="color:${color}">Note KPI (auto): ${autoScoreRound}/4</span>`;
    }

    // If a scoring field exists, set it
    // Common names: kpi_auto or score_kpi_auto
    const kpiAutoEl = byName('kpi_auto') || byName('score_kpi_auto');
    if (kpiAutoEl) {
      // If select, choose closest option 0..4
      const v = clamp(Math.round(autoScoreRound), 0, 4);
      kpiAutoEl.value = String(v);
      // Trigger change for any score recalculation logic
      kpiAutoEl.dispatchEvent(new Event('change', {bubbles:true}));
    }
  };

  const computeDebounced = debounce(compute, 120);

  // Listen to any input changes in the form (event delegation)
  form.addEventListener('input', (e) => {
    const t = e.target;
    if (!(t instanceof HTMLElement)) return;
    // Only recompute for relevant fields
    const name = t.getAttribute('name') || '';
    if (!name) return;
    if (/^(ca_|jours_ouvres_mois|cv_|cf_|tresorerie|creances_clients|stock_valeur|dettes_fournisseurs)/.test(name)) {
      computeDebounced();
    }
  }, {passive:true});

  // Also compute on load (once)
  window.addEventListener('load', () => compute(), {once:true});
})();
