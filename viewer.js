(() => {
  const token = document.currentScript.dataset.token;
  let lastTs = 0;

  async function poll() {
    try {
      const r = await fetch('status.php?s=' + encodeURIComponent(token), { cache: 'no-store' });
      const j = await r.json();
      if (j.ts && j.ts !== lastTs) {
        lastTs = j.ts;
        const img = document.getElementById('frame');
        img.src = 'store/' + encodeURIComponent(token) + '.jpg?t=' + j.ts;
        img.onload = () => {
          img.style.display = 'block';
          document.getElementById('empty').style.display = 'none';
        };
      }
      if (j.ts) {
        const age = Math.max(0, Math.floor(Date.now() / 1000 - j.ts));
        document.getElementById('status').textContent = 'posodobljeno pred ' + age + ' s';
      }
    } catch (e) { /* network hiccup, just retry */ }
    setTimeout(poll, 1500);
  }
  poll();
})();
