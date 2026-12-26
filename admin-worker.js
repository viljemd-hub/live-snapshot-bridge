// Ticks on its own interval and posts back. A Worker's timers are not
// subject to the browser's background-tab/window throttling the way the
// main document's setInterval is, so this keeps live-capture pushing
// steadily even while the admin tab is in the background (e.g. because
// you switched to the window you're sharing).
let timer = null;

onmessage = function (e) {
  if (e.data && e.data.type === 'start') {
    if (timer) clearInterval(timer);
    timer = setInterval(function () { postMessage('tick'); }, e.data.ms);
  } else if (e.data && e.data.type === 'stop') {
    if (timer) clearInterval(timer);
    timer = null;
  }
};
