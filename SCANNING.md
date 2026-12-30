# Setting up list scanning

The Android app can read a shopping list from a photo. The reading is done by
an AI that you, the administrator, connect to Nextcloud. This app doesn't come
with one, and the scan button stays hidden in the Android app until there is
one that can read photos.

You need:

- **Nextcloud 32 or later**
- **An AI provider for Nextcloud's "Analyze images" task**
- **An AI model that can read images**, on your own hardware or from a service

This guide uses [Ollama](https://ollama.com) on your own hardware, which is what
scanning has been tested with. Other providers of the "Analyze images" task
should work too.

> **Where the photos go:** Nextcloud sends each photo to the AI you choose. With
> Ollama on your own machine it stays on your hardware. With an online service
> it goes to that company, so let your users know.

## 1. Set up a model

Install Ollama on a machine that your Nextcloud server can reach, then download
a model:

```bash
ollama pull qwen3-vl:8b-instruct
```

This one gave the best results in our tests, though those were on a single
handwritten list. It took 2 to 3 seconds a column on an 8 GB graphics card.
`qwen3-vl:4b-instruct` needs less memory (4.2 GB rather than 5.8 GB with the
settings below), but we haven't compared how well it reads.

Choose an `instruct` model. Models that think before they answer can use up
their whole output limit on that, and return nothing.

These settings let the 8B model fit on an 8 GB card. Run
`sudo systemctl edit ollama` and add:

```ini
[Service]
Environment="OLLAMA_CONTEXT_LENGTH=8192"
Environment="OLLAMA_FLASH_ATTENTION=1"
Environment="OLLAMA_KV_CACHE_TYPE=q8_0"
```

Then run `sudo systemctl restart ollama`. After a scan, `ollama ps` should show
`100% GPU`. If part of it is on the CPU, scans will be much slower.

**If Ollama is on another machine,** it also has to listen on the network. Add
this to the same file, with that machine's own address:

```ini
Environment="OLLAMA_HOST=OLLAMA_ADDRESS:11434"
```

Ollama has no password, so use a firewall to let only your Nextcloud server
reach that port, and never open it to the internet.

## 2. Connect it to Nextcloud

Run the `occ` commands in this guide from your Nextcloud folder, as the web
server's user (`www-data` here).

1. Install the **Nextcloud Assistant** and **OpenAI and LocalAI integration**
   apps:
   ```bash
   sudo -u www-data php occ app:install assistant
   sudo -u www-data php occ app:install integration_openai
   ```
2. If Ollama is on the same machine or your local network, allow Nextcloud to
   connect to it. This applies to the whole server, not just to Ollama:
   ```bash
   sudo -u www-data php occ config:system:set allow_local_remote_servers --value=true --type=boolean
   ```
3. In **Administration settings → Assistant**, add Ollama as a service. The
   names below are from version 6.1 of the integration and may differ in others:

   | Setting | Value |
   |---|---|
   | Service URL | `http://OLLAMA_ADDRESS:11434/v1` |
   | Request timeout | `600` |
   | Text completion endpoint | Chat completions |
   | Image attachments (under Multimodal LLM Support) | On |
   | Max output tokens per request | `4000` |

   Don't skip the last one. The default of 1000 can be too low, and the scan
   then fails because the answer comes back empty.
4. Wait a minute and reload the page. Find **Analyze images** in the list of
   tasks, turn it on and choose your model. In British English it's spelt
   **Analyse images**.

## 3. Keep a worker running

Without a worker, a scan waits for Nextcloud's next background job run, which
is often up to five minutes away. A worker starts it within a second or so.

To try it out, run one in a terminal:

```bash
sudo -u www-data php occ taskprocessing:worker -v
```

To keep one running, create `/etc/systemd/system/nextcloud-ai-worker.service`,
changing the user and the path to match your server:

```ini
[Unit]
Description=Nextcloud AI worker
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/nextcloud
ExecStart=/usr/bin/php occ taskprocessing:worker -t 300
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Then start it:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now nextcloud-ai-worker
```

`-t 300` makes the worker restart every five minutes, so that it picks up
changed settings and updated apps. To apply a change straight away, run
`sudo systemctl restart nextcloud-ai-worker`.

## 4. Test it

1. In Nextcloud, open **Assistant**, choose **Analyze images**, add a photo of a
   list and ask it to write out the items. If this doesn't work, scanning won't
   either.
2. Open the Android app. There should be a camera button on the home screen, and
   on any list you can edit. If not, close the app fully and open it again.

## Tips for your users

- **Crop to the page,** by dragging the corners. The AI then has only the list
  to read.
- **Mark the columns.** If a list has more than one, add a line between them.
  Each column is then read by itself, which is much more accurate.
- **Check the result before adding it.** Handwriting can be misread, and items
  that are crossed out may still be included.

## Limits and privacy

- **Scans an hour:** each user can send 120 photos an hour, and each column
  counts as one. To change that, for example to 200:
  ```bash
  sudo -u www-data php occ config:system:set ratelimit_overwrite shopping_list.scan.create user limit --value=200 --type=integer
  sudo -u www-data php occ config:system:set ratelimit_overwrite shopping_list.scan.create user period --value=3600 --type=integer
  ```
- **Photos:** each one is kept in a private folder on the server while it waits,
  and deleted as soon as it has been read or has failed. If it's never read, a
  background job deletes it after a day.
- **Text:** the Android app deletes the scan from Nextcloud once it has the
  items. Any that are left behind are deleted after a day.

## If something goes wrong

| Problem | What to check |
|---|---|
| No camera button in the Android app | **Analyze images** is turned on with a model chosen, and the server has Nextcloud 32 or later |
| "None of your currently installed apps provide Task processing functionality" | The service is set up in the integration, then wait a minute and reload |
| **Analyze images** isn't in the list of tasks | **Image attachments** is on for the service |
| Scans wait for minutes | The worker is running: `systemctl status nextcloud-ai-worker` |
| Scans fail, and the log says the AI gave no answer | Raise **Max output tokens per request**, and use an `instruct` model |
| Scans fail for another reason | The Nextcloud log, and that the server can reach the AI: `curl http://OLLAMA_ADDRESS:11434/v1/models` |
| Scans are slow | `ollama ps` shows `100% GPU` |
| A changed setting makes no difference | Restart the worker |
| "You've scanned a lot of lists" | Raise the limit, as above |
