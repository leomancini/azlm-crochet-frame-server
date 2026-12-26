# AZLM Crochet Frame Server

Settings for the crochet frame's sparkles, and AI-made themes.

## How it runs

Plain PHP inside Apache. There is no Node server, port or pm2 process, and no packages to update.

- Apache settings: `apache.conf`. After changing it, copy it to `/etc/apache2/php-apps/azlm-crochet-frame-server.conf` on the server and reload Apache.
- Settings in `.env` (not in git): `API_KEY`, `SWITCHBOT_CONTROLLER_API_KEY`, `ANTHROPIC_API_KEY`
- Deploy: push to `main`.
- Errors: `/var/log/apache2/` on the server.
- Try it locally: `php -S localhost:8000 public/index.php`.

Settings are in `data/settings.json`, which is not in git.
The frame reads `/api/settings` over plain HTTP, so don't redirect HTTP to HTTPS here.

The Claude model is set in `lib/claude.php`.

Created: Sat 29 Mar 2025 06:05:50 PM EDT
