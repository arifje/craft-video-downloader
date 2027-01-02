# Changelog

## 2.7.0 - 2027-01-02

- New MCP tool `video_save_thumbnail`: creates a thumbnail from a video URL by saving the site's own thumbnail as a JPEG image asset, in the folder of an Assets field or a folder of your choice. The video is not downloaded. Agents could only find a link to the thumbnail in `video_inspect` before; its description now says that it saves nothing and names the new tool.

## 2.6.5 - 2027-01-01

- Reject invalid JSON cookie paths before merging to prevent accidental updates to cookies scoped to `/`. Omitted paths still default to `/`.

## 2.6.4 - 2026-12-30

- Keep long yt-dlp error messages valid for JSON responses when the length limit falls inside a multibyte character.

## 2.6.3 - 2026-12-28

- Show where to refresh Instagram cookies when yt-dlp receives HTML instead of JSON during inspection or download with cookies.

## 2.6.2 - 2026-12-20

- Reject JSON imports with missing or null cookie values to prevent accidental overwrites. Explicitly empty strings remain valid.

## 2.6.1 - 2026-12-18

- Group saved cookies by domain regardless of capitalization. Removing a domain now removes all case variants while keeping subdomains separate.

## 2.6.0 - 2026-12-10

- The Video Downloader Cookies utility has a **Download cookies.txt** button that downloads the saved cookies file as it is stored. Administrators only; Craft asks for the password first, the response is not cached and each download is logged.
- The utility has a **Clear all cookies** button that removes every saved cookie after a confirmation. It replaces the "Clear saved cookies" checkbox in the utility; the plugin settings page keeps the checkbox.

## 2.5.10 - 2026-12-09

- When a download with saved cookies fails, the message now shows yt-dlp's own error (for example "Account authentication is required") instead of only "Authenticated extraction failed". Only yt-dlp's ERROR lines are shown, and only when they contain no cookie value, cookie header or cookie record; otherwise the generic message stays. When the site asks for a login, the message says the saved cookies were not accepted as a login and should be exported again while signed in.

## 2.5.9 - 2026-12-08

- Fixed the Download button in the Scrape URL modal being cut off on shorter screens. Craft limits a modal to the window height and hid whatever did not fit, so a long list of resolutions pushed the footer out of view. The modal now scrolls, Cancel and Download stay pinned at the bottom, and the modal is resized whenever a step shows or hides content.

## 2.5.8 - 2026-12-06

- Enforce the 24-hour download retention period when fetching tool files, even before the next cleanup runs. Recent downloads remain available to their owner.

## 2.5.7 - 2026-11-28

- Merge pasted cookies into the saved set, updating matching records and removing duplicates without losing other cookies. Validate the merged size and serialize concurrent additions.
- Clarified the private cookie form’s add/update behavior; explicit clearing and domain removal remain available.

## 2.5.6 - 2026-11-23

- Added per-domain cookie removal in Settings and Utilities, keeping cookie names and values private.
- Serialized credential changes so simultaneous removals preserve each other; active downloads retain their private snapshots.

## 2.5.5 - 2026-11-21

- The Cookies field now shows what is saved: a **Saved cookies** table lists each domain, its number of cookies and the first expiry (expired ones are marked), the tip shows when they were last saved, and the empty field says that saved cookies are kept. Cookie names and values are still never shown.
- Pasting cookies is more forgiving: JSON exports (Cookie-Editor, EditThisCookie, Playwright) are converted to cookies.txt, and a missing header, a BOM, leading blank lines, spaces instead of tabs and decimal expiry times are fixed on save.
- A rejected paste now names the line that is wrong and says that nothing was saved, instead of only clearing the field.

## 2.5.4 - 2026-11-21

- Added an administrator-only Video Downloader Cookies utility for changing private cookies on production with `allowAdminChanges=false`, without saving project config.
- Fixed yt-dlp update instructions being mistaken for a login/bot-check error. TikTok unexpected webpage responses now get a specific diagnostic hint.

## 2.5.3 - 2026-11-16

- Added a write-only native Cookies textarea with private storage, replacement, explicit clearing and blank-input preservation.
- Kept Cookies file and environment-variable support as fallback; pasted cookies take precedence.
- Shared private per-process cookie snapshots across control-panel and MCP inspection and queued downloads, with atomic replacement, restrictive permissions and safe errors.
- Added Netscape format/size validation and offline credential/concurrency regressions. Documented shared storage requirements for workers.

## 2.5.2 - 2026-11-12

### Fixed
- **A download that failed in the queue kept saying "queued".** A job reports
  through its own record under `storage/video-downloader`. When the queue
  worker may not write there (it runs as another system user than the website,
  for one), the job failed in Craft's queue while its record stayed "queued"
  for ever: the Scrape URL modal kept waiting and `video_download_status` told
  an AI agent the download was still in the queue. The status now asks Craft's
  queue as well: a job that failed there is reported as failed, with the
  reason and without server paths, and a job that left the queue without a
  result is reported as failed too.
- A job that finds its record but may not write it stops before it downloads
  anything, with a message that says what to fix, instead of a raw
  `file_put_contents(): Permission denied`.
- The jobs folder is created group-writable (0775), like Craft's own storage
  folders, so a website and a queue worker that share a group can both write.
  An existing folder is left as it is: if the queue runs as another user, make
  `storage/video-downloader` writable for both.

## 2.5.1 - 2026-11-09

### Fixed
- **`video_download` put videos in the user's temporary uploads folder and
  reported them as done.** When a field's upload location uses the entry (for
  example `{owner.id}` on a field inside a Matrix block) and no entryId, or the
  owner's id instead of the block's, was passed, Craft resolves to the
  temporary uploads folder. That is a staging area the control panel empties on
  save, but nothing moves the file over MCP. The asset had no volume, so it
  could not be attached by natural key or previewed. Such downloads are now
  refused before anything is queued, with a message naming what to pass (the
  block's own entry id). The control panel's Scrape URL button is unchanged.
- `video_download_status` now adds a `warning` instead of a `key` with
  `volume: null` when a finished download sits in the temporary uploads folder.

## 2.5.0 - 2026-10-25

### Added
- **MCP tools** when Craft MCP Tools is installed, so an AI agent can do what
  the Scrape URL button does: `video_inspect` reads a URL's details and
  resolutions, `video_download` queues a download into an Assets field's
  upload folder, and `video_download_status` follows it to the new asset.

### Changed
- The field download checks and enqueueing moved from `DownloadController`
  into a `FieldDownloads` service that the control panel and the MCP tools
  share. `DownloadController::fieldIsAvailableToElement()` still works and
  delegates to it.

## 2.4.1 - 2026-10-22

### Fixed
- **TikTok downloads came with the TikTok logo/watermark.** TikTok offers a
  watermarked "download" file (no listed dimensions) next to clean streams.
  Since 2.4.0 the orientation rules let dimensionless formats through, so on
  a portrait TikTok the watermarked file won the first (landscape) rule.
  Now:
  - every rule excludes formats yt-dlp flags as watermarked
    (`[format_note!*=?watermarked]`);
  - orientation rules require real dimensions (strict `aspect_ratio`);
    dimensionless files are only a last resort, and never a watermarked one
    (a watermarked file is dimensionless too, so it would also slip past the
    Max resolution cap). If no clean stream fits the limit, the download
    fails with "format not available" instead of returning a watermarked or
    over-limit file.
- The "MP4" preset now recognises TikTok's H.264 streams (yt-dlp names them
  `h264`, not `avc1`), both when choosing and in the options list.

Verified with real yt-dlp (simulate) on a TikTok with a watermarked format
and on portrait/landscape X videos: TikTok picks the clean H.264 stream at
1080, 720, 576 and "best"; X picks are unchanged.

## 2.4.0 - 2026-10-09

### Fixed
- **Portrait videos downloaded at a low resolution** (e.g. a 1080x1920 X/
  Reels/TikTok video came back as 480x852, 1.3 MB instead of 1080p). Each
  resolution rule had a landscape and a portrait branch, and yt-dlp takes
  the first branch that matches: the landscape rule (height up to 1080) also
  matched small portrait streams. Both branches are now pinned to their
  orientation with `aspect_ratio`, for the field button, the download tool
  and the default selector. Verified with real yt-dlp on portrait and
  landscape X videos at 1080/720/480 for every preset (18/18 correct).

### Added
- **Choose the version in the field modal**: "Show options" lists every
  available resolution (dimensions, fps, estimated size; over-limit ones
  disabled) plus MP4 / Best quality, with the same loading indicator as the
  tool page. The download uses the chosen version; editing the URL resets
  the choices. New `video-downloader/download/inspect` action, gated like
  `create` (CP access, plugin enabled, field allowed).
- `tests/live/selectors.sh`: re-runs the real selectors through a current
  yt-dlp (simulate only) to catch platform format changes.
- e2e now also drives the field options step on Craft 4 and 5 and asserts
  the exact `-f` selector yt-dlp receives (31/31 on both).

## 2.3.0 - 2026-10-09

### Fixed
- **YouTube downloads failing with "HTTP Error 403: Forbidden"** while the
  options loaded fine. YouTube requires yt-dlp to solve a JavaScript
  challenge; the plugin now passes a JS runtime (`--js-runtimes deno:<path>`)
  and the EJS solver (`--remote-components ejs:github`) for YouTube URLs, the
  same approach craft-website-scraper uses.
- Failed jobs no longer retry silently. A retry kept the queue row "Reserved"
  after the editor had already been told the download failed (and for field
  downloads a successful retry created an asset nobody attached). Jobs are now
  single-attempt; just click Download again.

### Added
- **JS runtime (YouTube)** setting: empty auto-detects Deno (PATH,
  `~/.deno/bin`, `/home/*/.deno/bin`, `/usr/local/bin`, `/usr/bin`), or a full
  path / bare name / env var such as `$VIDEO_DOWNLOADER_JS_RUNTIME`. The
  settings page shows which runtime is in use, or warns when none is found.
- **Cookies file** setting (env-aware) for sign-in or bot-check gated videos.
- Failure hints: yt-dlp errors now come with the likely fix (install Deno,
  update yt-dlp, add a cookies file, resolution limit).

### Upgrade notes
- For YouTube, install Deno on the server and set
  `VIDEO_DOWNLOADER_JS_RUNTIME` to its full path (see README, "YouTube:
  install Deno"). Keep yt-dlp current with `yt-dlp -U`.

## 2.2.1 - 2026-10-09

### Changed
- Download tool: "Show options" now shows a visible working state (spinner,
  "Reading video information…", elapsed seconds, and a note when a site is
  slow) and locks the URL field until the options load.
- Download tool labels: "MP4 for Photos" is now "MP4" and the phone button
  "Save to Photos" is now "Save Video".

## 2.2.0 - 2026-10-09

### Added
- **Video Downloader CP page** (new nav item): paste a URL, see every
  resolution the post offers (dimensions, fps, estimated size, H.264
  availability), choose a format (MP4 for Photos, Best quality, Audio only)
  and download the result to your own device. On phones a **Save to Photos**
  button opens the native share sheet with the file; desktops download
  automatically. Resolutions above the Max resolution ceiling or the size cap
  are shown but disabled.
- **Download tool** setting (on by default) to switch the page off.
- Finished tool downloads are stored outside the web root, served only to the
  user who started them, and deleted after 24 hours.
- `tests/craft/e2e.sh`: end-to-end check of the tool against a real Craft
  install (verified on Craft 4.18.9 and 5.11.3), plus jsdom tests for the
  page and new offline PHP tests for format summarising, selectors, ceiling
  clamping and storage containment.

### Access
- Uses Craft's built-in **Access Video Downloader** permission (registered
  automatically for plugins with a CP section). Admins have it; grant it to
  other user groups to give them the tool. The action endpoints enforce the
  same permission, and the queue job re-checks it before downloading.


## 2.1.0 — 2026-10-05

### Added
- **Max resolution** setting (default **1080**): a resolution ceiling applied as
  an orientation-aware profile — 1080 allows up to 1920x1080 landscape AND
  1080x1920 portrait (Reels/TikTok/Shorts) while blocking 4K. Accepts an env
  var reference (e.g. `$VIDEO_DOWNLOADER_MAX_RESOLUTION`); empty or 0 disables
  the cap; an unresolvable value falls back to 1080 (fail-closed). While a
  ceiling is active the plugin builds a hard-capped yt-dlp selector (pre-merged
  mp4 first, every fallback capped — a video only available above the limit
  fails cleanly instead of silently exceeding it) and the **Format** setting is
  not used.

### Changed
- Downloads are now capped at the 1080 profile **by default**. Set Max
  resolution to 0 (or empty) to restore the previous unlimited behavior with
  your own Format selector.
- The README config-file example now uses `craft\helpers\App::env()` instead of
  `getenv()`.

## 2.0.1 — 2026-09-11

- Documentation: set the 2.0.0 release date in the changelog.

## 2.0.0 — 2026-09-11

Compatibility, security and reliability release. Craft 4 **and** Craft 5 are now
supported from this single codebase.

### Added
- **Craft 5 support** (`craftcms/cms: ^4.0 || ^5.0`): the asset chip is rendered
  via `app/render-elements` on Craft 5 (`elements/get-element-html` on Craft 4),
  nested Matrix *entries* (`…[entries][uid:…][fields][handle]`) and slideout
  namespaces are recognised, `selectElements()` is awaited (async in Craft 5),
  and static/read-only fields (`allowAdd: false`) are left alone.
- **Authorization** on `download/create`: control-panel access, permission to
  save the target element (when editing one), the field must be reachable from
  that element's field layout (directly or nested via Matrix / Neo / Super
  Table / CKEditor-style containers), and Craft's own `saveAssets:<volume>`
  permission on the destination — with the native exemption for the user's own
  temporary-uploads folder (unsaved elements).
- **Job ownership**: job records store the requesting user; `download/status`
  answers only for that user (404 otherwise, so ids don't leak).
- **Execution-time re-checks** in the queue job: plugin enabled, field still
  allowed by settings, folder still present, user still permitted.
- **SSRF guard**: URLs with embedded credentials are rejected; hosts that are or
  resolve to private/loopback/link-local/reserved addresses (cloud metadata
  included) are refused unless explicitly allow-listed. See the README for the
  deployment-level egress controls that complete this.
- **Output validation** before import: non-empty, within the size cap, a
  recognised AV container, and matching the field's allowed file kinds.
- **Retry safety**: the job implements a TTR sized to the configured timeout
  (no double delivery mid-download), retries at most once, and is idempotent —
  a retry can never create a duplicate asset.
- **Field-limit awareness**: the modal refuses to start or attach when the
  field is at its element limit.
- Executable test suites (`tests/php`, `tests/js`) using a stubbed yt-dlp and a
  mocked CP — no Craft install or network needed — plus a Craft 4/5 integration
  checklist in `tests/craft/INTEGRATION.md`.

### Changed
- **Upload-folder resolution moved to request time** (the editor's own web
  session), stored on the job. Console queue workers no longer depend on a
  logged-in user, and Craft's temporary-uploads behavior for unsaved elements
  is preserved.
- yt-dlp now runs with a `--` separator before the URL, `--socket-timeout`, and
  its stderr is sanitised (paths stripped, truncated) before reaching editors;
  full details go to the logs.
- The metadata probe uses the same shell-free process runner as the download
  (the `mikehaertl/php-shellcommand` dependency is no longer used).
- Status polling backs off after ~20 s and still stops as soon as the modal
  closes or the job finishes.
- Settings-screen field list uses a Craft-4.0-compatible enumeration
  (`getAllFields(false)`), so the plugin no longer relies on `getFieldsByType()`
  (Craft 4.4+).

### Fixed
- Temp-directory cleanup can no longer touch anything outside the plugin's own
  temp base, and failed/timed-out downloads always clean up after themselves.
- Duplicate "Scrape URL" modals from double-clicking the button.
- The button is inserted after the field's own buttons (not appended to the
  row), keeping it in place next to Craft 5.8's inline search input.

### Upgrade notes
- **Drain the queue before upgrading** (`php craft queue/run`): pending 1.x
  download jobs are not compatible with the 2.x job signature.
- **Removed fallback:** 1.x silently fell back to the field's volume root (or
  the first volume in the system) when the upload folder couldn't be resolved.
  2.0 fails with a clear error instead — give such fields a **Default Upload
  Location**.
- **New requirements for editors:** users now need CP access plus
  `Save assets` on the destination volume; downloads into other users' temp
  folders or unauthorized volumes are refused.
- **Private/internal URLs** are now rejected by default. If you intentionally
  scrape an internal host, add it to **Allowed hosts** (that skips the
  private-network check for that host).
- Settings are unchanged — nothing to migrate.

## 1.3.1 — 2026-06-08
- Settings UX: the per-field list is only shown when "Apply to" is set to
  "Only the fields selected below".

## 1.3.0 — 2026-06-08
- New **Video-capable fields only** setting (default on): the button skips
  fields whose allowed file types don't include video.

## 1.2.0 — 2026-06-08
- Support Assets fields nested in Matrix / Neo / Super Table blocks; fields are
  identified by id, and the settings list covers all field contexts.

## 1.1.0 — 2026-06-08
- Live download progress (percent, speed, ETA, bytes) and video metadata
  (title, uploader, duration, resolution, thumbnail) in the modal.

## 1.0.0 — 2026-06-07
- Initial release: "Scrape URL" button on Assets fields, queue-based yt-dlp
  download, client-side attach.
