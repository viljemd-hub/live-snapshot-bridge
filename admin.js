document.querySelectorAll('.copy-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var url = btn.dataset.url;
    var original = btn.textContent;
    function done(ok) {
      btn.textContent = ok ? 'Kopirano ✓' : 'napaka pri kopiranju';
      setTimeout(function () { btn.textContent = original; }, 1500);
    }
    function fallbackCopy() {
      var tmp = document.createElement('textarea');
      tmp.value = url;
      tmp.style.position = 'fixed';
      tmp.style.opacity = '0';
      document.body.appendChild(tmp);
      tmp.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(tmp);
      done(ok);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () { done(true); }, fallbackCopy);
    } else {
      fallbackCopy();
    }
  });
});

document.querySelectorAll('.revoke-form').forEach(function (form) {
  form.addEventListener('submit', function (e) {
    if (!confirm('Prekliči ta žeton?')) {
      e.preventDefault();
    }
  });
});

var CAPTURE_INTERVAL_MS = 2000;

function pushBlob(token, blob) {
  var body = new FormData();
  body.append('token', token);
  body.append('image', blob, 'frame.jpg');
  return fetch('push.php', { method: 'POST', body: body })
    .then(function (res) { return res.text().then(function (text) { return { ok: res.ok, text: text }; }); });
}

document.querySelectorAll('.capture-widget').forEach(function (widget) {
  var token = widget.dataset.token;
  var btn = widget.querySelector('.capture-btn');
  var switchBtn = widget.querySelector('.switch-btn');
  var status = widget.querySelector('.capture-status');
  var state = { stream: null, video: null, canvas: null, worker: null, inFlight: false };

  function stop(message) {
    if (state.worker) { state.worker.postMessage({ type: 'stop' }); state.worker.terminate(); }
    if (state.stream) state.stream.getTracks().forEach(function (t) { t.stop(); });
    state.stream = null;
    state.worker = null;
    btn.textContent = 'Zajemi okno v živo';
    switchBtn.style.display = 'none';
    status.textContent = message || '';
  }

  function captureFrame() {
    if (state.inFlight || !state.video) return;
    state.inFlight = true;
    var video = state.video;
    var canvas = state.canvas || (state.canvas = document.createElement('canvas'));
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(function (blob) {
      if (!blob) { state.inFlight = false; return; }
      pushBlob(token, blob).then(function (result) {
        state.inFlight = false;
        if (result.ok && result.text.trim() === 'ok') {
          status.textContent = 'deli v živo — zadnji zajem pravkar';
          var tsCell = widget.closest('tr') ? widget.closest('tr').querySelector('.ts-cell') : null;
          if (tsCell) tsCell.textContent = 'pravkar';
        } else {
          status.textContent = 'napaka pri pošiljanju: ' + result.text;
        }
      }).catch(function (err) {
        state.inFlight = false;
        status.textContent = 'napaka pri pošiljanju: ' + err;
      });
    }, 'image/jpeg', 0.85);
  }

  function start() {
    // Stop whatever's currently streaming first (getDisplayMedia can't
    // switch its source — each pick is a new stream), then open the
    // browser's picker for the new window/tab/screen.
    if (state.stream) {
      state.stream.getTracks().forEach(function (t) { t.stop(); });
      if (state.worker) { state.worker.postMessage({ type: 'stop' }); state.worker.terminate(); }
    }
    navigator.mediaDevices.getDisplayMedia({ video: { displaySurface: 'window' }, audio: false })
      .then(function (stream) {
        state.stream = stream;
        var video = document.createElement('video');
        video.srcObject = stream;
        video.muted = true;
        video.play();
        state.video = video;
        stream.getVideoTracks()[0].addEventListener('ended', function () {
          if (state.stream === stream) stop('deljenje ustavljeno');
        });
        btn.textContent = 'Ustavi deljenje';
        switchBtn.style.display = '';
        status.textContent = 'deli v živo…';
        video.addEventListener('loadedmetadata', function () {
          captureFrame();
          state.worker = new Worker('admin-worker.js');
          state.worker.onmessage = function (e) {
            if (e.data === 'tick') captureFrame();
          };
          state.worker.postMessage({ type: 'start', ms: CAPTURE_INTERVAL_MS });
        });
      })
      .catch(function (err) {
        status.textContent = 'ni dovoljenja ali preklicano';
      });
  }

  btn.addEventListener('click', function () {
    if (state.stream) {
      stop('ustavljeno');
      return;
    }
    start();
  });

  switchBtn.addEventListener('click', start);
});

document.querySelectorAll('.push-form').forEach(function (form) {
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var token = form.dataset.token;
    var fileInput = form.querySelector('input[type=file]');
    var status = form.querySelector('.push-status');
    var button = form.querySelector('button');
    if (!fileInput.files.length) return;

    var body = new FormData();
    body.append('token', token);
    body.append('image', fileInput.files[0]);

    button.disabled = true;
    status.textContent = 'pošiljam…';

    fetch('push.php', { method: 'POST', body: body })
      .then(function (res) { return res.text().then(function (text) { return { ok: res.ok, text: text }; }); })
      .then(function (result) {
        button.disabled = false;
        if (result.ok && result.text.trim() === 'ok') {
          status.textContent = 'poslano ✓';
          var tsCell = form.closest('tr') ? form.closest('tr').querySelector('.ts-cell') : null;
          if (tsCell) tsCell.textContent = 'pravkar';
        } else {
          status.textContent = 'napaka: ' + result.text;
        }
      })
      .catch(function (err) {
        button.disabled = false;
        status.textContent = 'napaka: ' + err;
      });
  });
});
