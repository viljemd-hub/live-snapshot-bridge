<?php
$token = $_GET['s'] ?? '';
if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
    http_response_code(400);
    exit('Manjka ali neveljaven dostopni žeton (?s=...).');
}
?><!doctype html>
<html lang="sl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Predstavitev v živo</title>
<style>
  html, body {
    margin: 0;
    height: 100%;
    background: #111;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-family: -apple-system, Segoe UI, Roboto, sans-serif;
  }
  #frame {
    width: 96vw;
    height: 90vh;
    object-fit: contain;
    border-radius: 6px;
    box-shadow: 0 0 40px rgba(0, 0, 0, .6);
    display: none;
  }
  #empty { color: #888; font-size: 18px; }
  #status {
    position: fixed;
    bottom: 10px;
    right: 16px;
    color: #666;
    font-size: 12px;
  }
</style>
</head>
<body>
  <img id="frame" alt="">
  <div id="empty">Čakam na prvo sliko…</div>
  <div id="status"></div>

  <script src="viewer.js" data-token="<?= htmlspecialchars($token, ENT_QUOTES) ?>"></script>
</body>
</html>
