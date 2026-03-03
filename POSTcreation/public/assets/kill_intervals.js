// Emergency anti-freeze: stop runaway intervals/timeouts created by legacy scripts.
// Intentionally aggressive to stabilize the browser on slow devices.
(function(){
  function killAll(){
    for (let i = 1; i < 10000; i++) {
      try { clearInterval(i); } catch (e) {}
      try { clearTimeout(i); } catch (e) {}
    }
  }

  killAll();
  setTimeout(killAll, 250);
  setTimeout(killAll, 800);
  setTimeout(killAll, 1800);

  window.__pcKillIntervals = killAll;
})();
