/**
 * Consulting 4 KPI - Button-based calculator (prevents heavy live loops)
 * - Clears runaway intervals that can freeze the browser
 * - Adds a "Calculer KPI" button on consult_edit.php?lvl=4
 * - Computes KPIs and writes results into hidden fields + sets kpi_auto score
 */
(function(){
  function qs(sel, root){ return (root||document).querySelector(sel); }
  function getParam(name){
    try { return new URL(window.location.href).searchParams.get(name); } catch(e){ return null; }
  }
  function num(v){
    if(v==null) return 0;
    if(typeof v !== 'string') v = String(v);
    v = v.replace(/\s+/g,'').replace(',', '.');
    var n = parseFloat(v);
    return isFinite(n) ? n : 0;
  }
  function fmtMoney(n){
    if(!isFinite(n)) return '–';
    return n.toLocaleString('fr-FR', {maximumFractionDigits: 0}) + ' MAD';
  }
  function fmtPct(n){
    if(!isFinite(n)) return '–';
    return (n*100).toLocaleString('fr-FR', {maximumFractionDigits: 1}) + ' %';
  }
  function fmtNum(n, digits){
    if(!isFinite(n)) return '–';
    return n.toLocaleString('fr-FR', {maximumFractionDigits: digits ?? 2});
  }
  function ensureHidden(form, name){
    var el = qs('[name="'+name+'"]', form);
    if(!el){
      el = document.createElement('input');
      el.type = 'hidden';
      el.name = name;
      form.appendChild(el);
    }
    return el;
  }
  function readVal(form, name){
    var el = qs('[name="'+name+'"]', form);
    if(!el) return 0;
    return num(el.value);
  }
  function computeKpis(form){
    var ca_mensuel = readVal(form,'ca_mensuel');
    var ca_journalier = readVal(form,'ca_journalier');
    var jours = readVal(form,'jours_ouvres_mois');
    if(!ca_mensuel && ca_journalier && jours) ca_mensuel = ca_journalier*jours;
    if(!ca_journalier && ca_mensuel && jours) ca_journalier = ca_mensuel/jours;

    var cv_percent = readVal(form,'cv_percent');
    var cv_montant = readVal(form,'cv_montant');
    var cv_details = readVal(form,'cv_matieres') + readVal(form,'cv_emballage') + readVal(form,'cv_transport')
                   + readVal(form,'cv_commissions') + readVal(form,'cv_autres');

    var cv = 0;
    if(ca_mensuel>0 && cv_percent>0){
      cv = ca_mensuel * (cv_percent/100.0);
    }else if(cv_montant>0){
      cv = cv_montant;
    }else{
      cv = cv_details;
    }

    var cf = readVal(form,'cf_loyer') + readVal(form,'cf_salaires') + readVal(form,'cf_eau_elec')
           + readVal(form,'cf_internet') + readVal(form,'cf_transport') + readVal(form,'cf_autres');

    var treso = readVal(form,'tresorerie_dispo');
    var creances = readVal(form,'creances_clients');
    var dettes = readVal(form,'dettes_fournisseurs');
    var stock = readVal(form,'stock_valeur');

    var mcv = ca_mensuel - cv;
    var taux_mcv = (ca_mensuel>0) ? (mcv/ca_mensuel) : NaN;
    var rex = mcv - cf;
    var marge_nette = (ca_mensuel>0) ? (rex/ca_mensuel) : NaN;
    var point_mort_ca = (taux_mcv>0) ? (cf/taux_mcv) : NaN;
    var point_mort_jours = (ca_journalier>0 && isFinite(point_mort_ca)) ? (point_mort_ca/ca_journalier) : NaN;
    var runway = (cf>0) ? (treso/cf) : NaN;
    var bfr = creances + stock - dettes;

    function scorePiece(val, cuts){
      for(var i=0;i<cuts.length;i++){
        if(val>=cuts[i][0]) return cuts[i][1];
      }
      return 0;
    }
    var s_mcv = scorePiece(taux_mcv, [[0.40,1],[0.25,0.75],[0.15,0.5],[0.05,0.25]]);
    var s_marge = scorePiece(marge_nette, [[0.15,1],[0.08,0.75],[0.03,0.5],[0.01,0.25]]);
    var s_runway = scorePiece(runway, [[3,1],[2,0.75],[1,0.5],[0.5,0.25]]);
    var s_pm = 0;
    if(isFinite(point_mort_jours)){
      if(point_mort_jours<=15) s_pm=1;
      else if(point_mort_jours<=30) s_pm=0.75;
      else if(point_mort_jours<=60) s_pm=0.5;
      else if(point_mort_jours<=90) s_pm=0.25;
    }
    var note = s_mcv + s_marge + s_runway + s_pm;

    return {ca_mensuel, ca_journalier, cv, cf, mcv, taux_mcv, rex, marge_nette, point_mort_ca, point_mort_jours, runway, bfr, note};
  }

  function buildPanel(){
    var wrap = document.createElement('div');
    wrap.className = 'card shadow-sm mb-3';
    wrap.innerHTML = `
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
          <div>
            <div class="h5 mb-0">KPIs calculés</div>
            <div class="text-muted small">Cliquez sur “Calculer KPI” pour générer et enregistrer les indicateurs avant d’enregistrer le consulting.</div>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary" id="btnKpiCalc">Calculer KPI</button>
          </div>
        </div>
        <hr class="my-3"/>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <tbody>
              <tr><th style="width:40%">CA mensuel (calculé)</th><td id="kpi_ca_mois">–</td></tr>
              <tr><th>Coûts variables (calculés)</th><td id="kpi_cv">–</td></tr>
              <tr><th>Charges fixes (calculées)</th><td id="kpi_cf">–</td></tr>
              <tr><th>MCV</th><td id="kpi_mcv">–</td></tr>
              <tr><th>Taux MCV</th><td id="kpi_taux_mcv">–</td></tr>
              <tr><th>Résultat d’exploitation (REX)</th><td id="kpi_rex">–</td></tr>
              <tr><th>Marge nette</th><td id="kpi_marge_nette">–</td></tr>
              <tr><th>Point mort (CA)</th><td id="kpi_point_mort_ca">–</td></tr>
              <tr><th>Point mort (jours)</th><td id="kpi_point_mort_jours">–</td></tr>
              <tr><th>Runway trésorerie (mois)</th><td id="kpi_runway">–</td></tr>
              <tr><th>BFR simplifié</th><td id="kpi_bfr">–</td></tr>
              <tr><th>Note KPI (auto)</th><td id="kpi_note">–</td></tr>
            </tbody>
          </table>
        </div>
        <div class="small text-muted mt-2" id="kpi_msg"></div>
      </div>
    `;
    return wrap;
  }

  function clearRunawayIntervals(){
    for(var i=1;i<=9999;i++){
      try { clearInterval(i); } catch(e){}
      try { clearTimeout(i); } catch(e){}
    }
  }

  function init(){
    var lvl = getParam('lvl');
    if(String(lvl) !== '4') return;

    clearRunawayIntervals();

    var form = qs('form');
    if(!form) return;

    if(qs('#btnKpiCalc')) return;

    var panel = buildPanel();
    var h = qs('h1,h2');
    if(h && h.parentElement){
      h.parentElement.insertAdjacentElement('afterend', panel);
    }else{
      form.insertAdjacentElement('afterbegin', panel);
    }

    function applyToForm(k){
      ensureHidden(form,'kpi_ca_mensuel_calc').value = String(Math.round(k.ca_mensuel||0));
      ensureHidden(form,'kpi_cv_calc').value = String(Math.round(k.cv||0));
      ensureHidden(form,'kpi_cf_calc').value = String(Math.round(k.cf||0));
      ensureHidden(form,'kpi_mcv').value = String(Math.round(k.mcv||0));
      ensureHidden(form,'kpi_taux_mcv').value = String(isFinite(k.taux_mcv)?k.taux_mcv:0);
      ensureHidden(form,'kpi_rex').value = String(Math.round(k.rex||0));
      ensureHidden(form,'kpi_marge_nette').value = String(isFinite(k.marge_nette)?k.marge_nette:0);
      ensureHidden(form,'kpi_point_mort_ca').value = String(isFinite(k.point_mort_ca)?Math.round(k.point_mort_ca):0);
      ensureHidden(form,'kpi_point_mort_jours').value = String(isFinite(k.point_mort_jours)?Math.round(k.point_mort_jours):0);
      ensureHidden(form,'kpi_runway_mois').value = String(isFinite(k.runway)?k.runway:0);
      ensureHidden(form,'kpi_bfr').value = String(Math.round(k.bfr||0));
      ensureHidden(form,'kpi_note_auto').value = String(k.note.toFixed(2));

      var kpiAuto = qs('[name="kpi_auto"]', form);
      if(kpiAuto){
        var v = Math.max(0, Math.min(4, Math.round(k.note)));
        kpiAuto.value = String(v);
      }
    }

    function updatePanel(k){
      qs('#kpi_ca_mois').textContent = fmtMoney(k.ca_mensuel);
      qs('#kpi_cv').textContent = fmtMoney(k.cv);
      qs('#kpi_cf').textContent = fmtMoney(k.cf);
      qs('#kpi_mcv').textContent = fmtMoney(k.mcv);
      qs('#kpi_taux_mcv').textContent = fmtPct(k.taux_mcv);
      qs('#kpi_rex').textContent = fmtMoney(k.rex);
      qs('#kpi_marge_nette').textContent = fmtPct(k.marge_nette);
      qs('#kpi_point_mort_ca').textContent = fmtMoney(k.point_mort_ca);
      qs('#kpi_point_mort_jours').textContent = isFinite(k.point_mort_jours) ? (fmtNum(k.point_mort_jours,0) + ' jours') : '–';
      qs('#kpi_runway').textContent = isFinite(k.runway) ? (fmtNum(k.runway,2) + ' mois') : '–';
      qs('#kpi_bfr').textContent = fmtMoney(k.bfr);
      qs('#kpi_note').textContent = fmtNum(k.note,2) + ' / 4';
    }

    qs('#btnKpiCalc').addEventListener('click', function(){
      var k = computeKpis(form);
      updatePanel(k);
      applyToForm(k);
      qs('#kpi_msg').textContent = "KPIs calculés et copiés dans le formulaire. Vous pouvez maintenant enregistrer le consulting.";
    });
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', init);
  }else{
    init();
  }
})();
