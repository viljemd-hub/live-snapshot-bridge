# live-snapshot-bridge

![Live Snapshot Bridge demo](docs/live-snapshot-bridge.gif)

> [See it in action / project page →](https://apartmamatevz.si/live-snapshot-bridge/)

> Part of the [CM Ecosystem](https://cmrelay.eu) — open-source channel-manager
> tools for independent hotels and apartments
> ([CM Free](https://github.com/viljemd-hub/channel-manager) ·
> [CM Relay](https://github.com/viljemd-hub/cm-relay-repo)). This particular
> tool isn't channel-manager specific — it's a small side utility that came
> out of CM Relay partner onboarding calls — but it's released from the same
> project.

A tiny PHP app for showing someone "what you're looking at right now" without a
screen-sharing app, a meeting link, or any browser extension on their side.

You push a screenshot (any image) to a token-scoped endpoint whenever you want
to update what they see. They just have a URL open — a plain web page with an
auto-refreshing `<img>`, styled like a slide in a presentation frame. No
WebRTC, no signaling, no accounts, no screen-share permission prompts.

Useful for things like: live-narrating a debugging/integration session to a
non-technical collaborator, sharing progress during a long-running task,
pairing over chat with periodic visual checkpoints instead of a video call.

## How it works

- `push.php` — accepts `POST` with `token` + `image` (multipart), validates
  the upload is a real image, saves it as `store/<token>.jpg`, and writes a
  timestamp file next to it.
- `status.php` — returns `{"ts": <unix time>}` for a token, so the viewer can
  poll cheaply without re-downloading the image every time.
- `index.php` — the viewer page. Polls `status.php` every 1.5s; when the
  timestamp changes, it swaps the `<img>` source (cache-busted) to the new
  frame. Dark background, centered frame, small "updated Ns ago" indicator.
- `push.sh` — a one-line helper: `./push.sh <image_path> <token>`.
- `admin.php` (+ `admin.js`, `admin-worker.js`) — a small UI to generate
  tokens, see which ones are active (last push time), push a single frame
  from a file picker, share a window/tab/screen live (browser's own picker
  via `getDisplayMedia`, auto-pushing a frame every ~2s until stopped), copy
  a token's viewer URL, and revoke tokens. The auto-push tick runs in a Web
  Worker (`admin-worker.js`) rather than a plain `setInterval`, since
  browsers throttle timers in a backgrounded tab — which the admin tab
  becomes as soon as you switch to the window you're sharing. Protected by
  its own bearer token, auto-generated on first visit into a gitignored
  `.admin_secret` file next to the script; open `admin.php` once and it
  prompts for that key (also readable server-side via `cat .admin_secret`).

A "token" is just a random string (16–64 chars, `[A-Za-z0-9_-]`) you pick
yourself — generate one with e.g. `openssl rand -hex 16`. It acts as a
capability: whoever has the full viewer URL (`index.php?s=<token>`) can see
the frames pushed under that token. There is no session registration step —
the first `push.php` call for a token creates its storage on the fly.

## Deploying

Drop the files on any PHP-capable web server. `store/` needs to be writable
by the web server user. Nothing else is required — no database, no cron, no
build step.

```
your-domain.tld/
├── index.php     # viewer
├── push.php      # upload endpoint
├── status.php    # polling endpoint
├── viewer.js     # viewer page logic (kept external for strict CSP setups)
├── push.sh       # CLI helper to push one image
└── store/        # runtime data, gitignored
```

If the server sends a restrictive `Content-Security-Policy` (no
`'unsafe-inline'` for scripts), this already works out of the box since the
viewer logic lives in `viewer.js`, loaded same-origin.

## Pushing frames

```bash
TOKEN=$(openssl rand -hex 16)
./push.sh /path/to/screenshot.png "$TOKEN"
echo "Viewer URL: https://your-domain.tld/?s=$TOKEN"
```

Push again (same token, new image) whenever the picture should change — once
per manual screenshot, or from a loop/cron if you want it closer to live.

## Security notes

- The token is a bearer capability, not a login — anyone with the URL can
  view (and, knowing the token, push to) that stream. Use a long random
  token and don't publish the URL anywhere public.
- `push.php` verifies the upload is a decodable image (`getimagesize`)
  before saving it, but does no other content filtering.
- There's no rate limiting or storage cleanup in this minimal version — old
  tokens' files stay in `store/` until removed manually.
