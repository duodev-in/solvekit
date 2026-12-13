# SolveKit: next deployment

Tasks for the next production deployment of SolveKit (`solvekit.duodev.in`), its setup in DD Management (`management.duodev.in`), and the matching legal pages on `legal.duodev.in`.

**Audience:** the operator who runs the deployment on the production server (`ssh oracle-prod`). Follow `/opt/docker/AGENTS.md` and `/opt/docker/apps/SERVER_SETUP.md` on the server; where they disagree with this file, stop and ask the owner.

## Deployment status (2026-12-13)

| Section | State |
|---|---|
| §3 Set up SolveKit in DD Management | **Done** (token `solvekit-web production` trimmed to `blog:read`, `contact:write` on 2026-12-13) |
| §4 Deploy SolveKit | **Done, deployed 2026-12-13**: `23c3c42` → `7d4b16a` (DD Help Release 6, step R6-11) |
| §5 Legal pages on legal.duodev.in | **Not done** (pending) |
| §6 `LEGAL_*_URL` in SolveKit | **Not done** (pending, after §5) |

Recorded from the Release 6 handoff (`dd-idp/docs/runbooks/RELEASE6_DEPLOY_SUMMARY_2026-12-13.md`; detailed log in
the server's `/opt/docker/apps/DEPLOYMENT_TASKS.md` §18.17). What was done on 2026-12-13:

- **DD Apps product** (owner decision): SolveKit was added to dd-apps as a product, id
  `01a26c24-6808-70f2-8b8f-c37bbbe4098c`, type individual, website `https://solvekit.duodev.in`, **no OAuth client**
  (SolveKit has no sign-in).
- **DD Help:** products refreshed from DD Apps; SolveKit's DD Help product slug set to `solvekit`, so the bug and
  feature forms open with SolveKit pre-selected.
- **`.env`:** `DD_HELP_URL` and `DD_HELP_PRODUCT=solvekit` added.
- **Server checkout:** `git config core.fileMode false` in `/opt/docker/apps/solvekit/src`, because the working tree
  showed mode-only changes.
- **DD Management token** `solvekit-web production`: scopes trimmed to `blog:read` and `contact:write` (the
  `feedback:*` scopes were removed).
- **Redirects:** `/report-a-bug` and `/request-a-feature` answer 301 to DD Help with SolveKit pre-selected.
- Server-side checks of §4.3 passed. Still to do in a signed-in browser: send a test contact message (§4.3 step 5).
- Backups of this step (with a dd_apps dump): `/opt/docker/deploy/solvekit-r6-20261213/` on the server.

## 1. Production status

Checked read-only on 2026-11-16. Nothing on the server was changed.

| Item | State on the server |
|---|---|
| App folder | `/opt/docker/apps/solvekit` (`docker-compose.yml`, code in `src/`) |
| Containers | `solvekit` (app) and `solvekit-worker`, both running |
| Code | `main` at `ad88714`, working tree clean, level with `origin/main` |
| Config and routes | Cached (`bootstrap/cache/config.php`, `routes-v7.php`, built 2026-11-05) |
| Frontend build | `public/build` built on the host on 2026-11-05. It is not in git. The container has no Node; the host has Node 22. |
| Database | MySQL. This release adds two migrations (section 3.2). |
| Queue and scheduler | `solvekit-worker` runs `queue:work` and `schedule:run` every minute (`_base/supervisord-worker.conf`); `QUEUE_CONNECTION=database`. This release relies on both. |
| DD Management | No `DD_MANAGEMENT_*` settings in SolveKit's `.env`; no SolveKit product found in DD Management's repository |
| Ads | `ADSENSE_ENABLED=true`, `ADSENSE_PREVIEW=true`, client `ca-pub-1701186115041469` |
| Social preview images | Missing: `public/images/` does not exist, so shared links show no image |
| Legal pages | No SolveKit product on `legal.duodev.in` (`/products/solvekit` returns 404) |
| Disk | 54 GB free on `/` |

## 2. What this release changes

- **Landing page** (`/`): new page with search, a working unit converter, all 15 subjects with live counts, and a "Start here" list. Served by `HomeController`; content settings are in `config/home.php`.
- **Site search**: a search box in the navbar of every page and in the landing page hero. It downloads `/search-index.json` (new route, about 310 KB before compression) the first time a visitor focuses a search box.
- **Section index pages** (`/math`, `/finance` and the other 13): one shared layout with an in-page filter.
- **Footer**: lists the subjects; legal links appear only when the `LEGAL_*_URL` settings are set (section 6).
- **Social preview images**: `public/images/og-image.jpg` and `twitter-image.jpg` are now in the repository.
- **Ads**: no change to ad placements. A new test checks that every calculator page renders its three ad slots.
- **Legal texts**: four documents in `resources/legal/solvekit/` to publish on `legal.duodev.in` (section 5). SolveKit itself does not serve them.
- **Contact → DD Management**: the contact form saves locally first (an outbox) and a queued job, `App\Jobs\DeliverToDdManagement`, sends it to the DD Management API with an `Idempotency-Key`. The scheduled command `submissions:deliver` (every 10 minutes) sends anything still waiting.
- **Bug reports and feature requests → DD Help** (DD Help G-07, DH-04): SolveKit no longer has its own forms. "Report a bug", "Request a calculator" and a calculator's "Report a problem" link open DD Help's form with SolveKit pre-selected (`https://help.duodev.in/feedback/new?product=solvekit&type=bug` or `type=feature`); the footer has a **Help** link to `https://help.duodev.in/p/solvekit`. The old addresses `/report-a-bug` and `/request-a-feature` answer 301 to DD Help; `/reports/{token}` (private status links from the in-app forms, which never reached production) redirects to the report on DD Help. Settings: `DD_HELP_URL` (default `https://help.duodev.in`) and `DD_HELP_PRODUCT` (default `solvekit`). SolveKit must be shown in DD Help (DD Help admin, **Products**) for the pre-selection to work. **The local super-admin pages for contact messages, bug reports and feature requests are removed**; staff work in DD Management. Rows that existed before this release are marked `local_only` and are never sent.
- **Blog** at `/blog`, `/blog/{slug}`, `/blog/sitemap.xml` and `/blog/feed`, read from DD Management. Old URLs are answered from DD Management's redirects before the 404 page. The Blog links in the navbar, footer and home page appear only when the product has published posts.
- **Star rating prompt**: after a visitor gets results from 3 different calculators, a small card asks for 1-5 stars and an optional comment (at most once every 30 days). Ratings are stored locally in `site_ratings` (no IP or user agent) and shown on the new **Ratings** page in `/admin`.
- **Permissions** (`config/roles.php`): the bug report, feature request and contact message permissions are removed; `view site ratings` is added (superadmin and developer).

No new Composer or npm packages. Two migrations, one new scheduled command, one queued job.

## 3. Set up SolveKit in DD Management

**Done** (state 2026-12-13): the token exists; its scopes were trimmed to `blog:read`, `contact:write` on 2026-12-13.

Do this before deploying, or right after: until a token is set, SolveKit keeps every form submission in its outbox and hides the blog, so nothing is lost either way.

1. **Product** (a DD Management super-admin, **Products** page): create **SolveKit** with
   - website `https://solvekit.duodev.in` and the post link pattern `https://solvekit.duodev.in/blog/{slug}` (the default for that website). Without them the blog sitemap and feed answer `409 post_url_not_configured`, which SolveKit shows as a 404;
   - a ticket prefix, for example `SK` (references of bug reports filed on DD Help then look like `SK-BUG-12`). **The prefix is the owner's choice.**
2. **Token** (**Developers → API access → New token**): product SolveKit, name `solvekit-web production`, scopes **`blog:read`, `contact:write`** (no `feedback:*` scopes: bug reports and feature requests are filed on DD Help since G-07; a token made earlier with them can have them removed). Optionally restrict it to the server's outbound IP address. Copy it once.
3. Add to `/opt/docker/apps/solvekit/src/.env` (do not paste the token anywhere else):

   ```dotenv
   DD_MANAGEMENT_API_URL=https://management.duodev.in/api/v1
   DD_MANAGEMENT_API_TOKEN=svc_…
   ```

   SolveKit runs on the same server. If the owner wants it to call DD Management over the Docker `internal` network instead of the public hostname, use the internal URL the other apps use for DD Management and check that DD Management accepts it.
4. Check the token from inside the container:

   ```bash
   docker exec solvekit php artisan tinker --execute 'echo json_encode(Http::withToken(config("services.dd_management.token"))->acceptJson()->get(config("services.dd_management.url")."/me")->json("data.product"));'
   ```

   Expected: `{"slug":"solvekit",…,"is_active":true}`. A `401` or `403` means the token or its product is wrong.

## 4. Deploy SolveKit

Release commit: `7d4b16a` (`main`). **Done: deployed 2026-12-13** (from `23c3c42`).

### 4.1 Before you start

```bash
cd /opt/docker/apps/solvekit/src
git status -sb            # must be clean and on main
git log --oneline -1      # expected: ad88714, or a later commit already deployed
df -h /                   # AGENTS.md asks for free space before a host build
```

Stop if the working tree is not clean.

### 4.2 Deploy

This is the standard update from `SERVER_SETUP.md` §13.2. Frontend assets changed, so the host build is required.

```bash
cd /opt/docker/apps/solvekit/src
sudo chown -R 1001:1001 .
git pull --ff-only origin main
docker exec solvekit composer install --no-dev --optimize-autoloader
docker exec solvekit php artisan migrate --force          # check DB_DATABASE in .env first
docker exec solvekit php artisan db:seed --class=RolesAndPermissionsSeeder --force
docker exec solvekit php artisan optimize:clear && docker exec solvekit php artisan optimize
npm ci && npm run build && rm -rf node_modules && npm cache clean --force
sudo chown -R 1001:1001 /opt/docker/apps/solvekit/src && chmod -R 775 storage bootstrap/cache
docker restart solvekit-worker
```

The migrations add outbox columns to `contact_messages`, `bug_reports` and `feature_requests` (existing rows become `local_only`) and create `site_ratings`. The seeder removes the old contact, bug and feature permissions and adds `view site ratings`; it only touches roles and permissions.

### 4.3 Check

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://solvekit.duodev.in/                     # 200
curl -s https://solvekit.duodev.in/ | grep -o '<title>[^<]*'                              # "SolveKit - 3,329 Free Online Calculators and Converters"
curl -s -o /dev/null -w '%{http_code} %{content_type}\n' https://solvekit.duodev.in/search-index.json   # 200 application/json
curl -s -o /dev/null -w '%{http_code}\n' https://solvekit.duodev.in/images/og-image.jpg  # 200
curl -s -o /dev/null -w '%{http_code}\n' https://solvekit.duodev.in/math                 # 200
curl -s https://solvekit.duodev.in/math/percentages/percentage-calculator | grep -c 'data-ad-unit'   # 3
curl -s https://solvekit.duodev.in/math/percentages/percentage-calculator | grep -c 'data-site-rating'   # 1
docker exec solvekit php artisan schedule:list | grep submissions:deliver                  # every ten minutes
```

With the DD Management token set (section 3):

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://solvekit.duodev.in/blog              # 200 (404 if no token)
curl -s -o /dev/null -w '%{http_code}\n' https://solvekit.duodev.in/blog/sitemap.xml  # 200
```

Then in a browser:

1. Open the home page, type `mortgage` in the search box and press Enter. It should open a mortgage calculator.
2. Change the value in the Quick convert card. The result should update as you type.
3. On a phone-width window, tap the search icon in the navbar and search from there.
4. Open any calculator and confirm ads still load.
5. Send a test contact message. Within a minute it should appear in DD Management under SolveKit; the `/admin` dashboard's **Sent to DD Management** card should show it as sent.
6. Open a calculator's "Report a problem" link. It should open DD Help's bug report form with SolveKit selected. `/report-a-bug` and `/request-a-feature` should redirect there too, and the footer's **Help** link should open `https://help.duodev.in/p/solvekit`.
7. Get results in three different calculators: the rating card appears; rate it, then check `/admin/ratings`. Delete the test rating afterwards (`docker exec solvekit php artisan tinker --execute 'App\Models\SiteRating::latest()->first()?->delete();'`).
8. If the blog has posts: the navbar shows **Blog**, and `/blog` lists them.

### 4.4 Roll back

```bash
cd /opt/docker/apps/solvekit/src
docker exec solvekit php artisan migrate:rollback --step=2 --force   # BEFORE resetting the code; see the note below
git reset --hard ad88714          # only if `git status` was clean before the pull
docker exec solvekit composer install --no-dev --optimize-autoloader
docker exec solvekit php artisan optimize:clear && docker exec solvekit php artisan optimize
npm ci && npm run build && rm -rf node_modules && npm cache clean --force
sudo chown -R 1001:1001 /opt/docker/apps/solvekit/src
docker restart solvekit-worker
```

Rolling back the migrations drops `site_ratings` and the outbox columns, so ratings, DD Management references, access keys and status page links collected since the release are lost (the items themselves stay in DD Management). If only the code is the problem, prefer fixing forward. The old permissions come back only after running the old seeder again: `docker exec solvekit php artisan db:seed --class=RolesAndPermissionsSeeder --force` after the reset.

## 5. Publish the legal pages on legal.duodev.in

**Not done yet** (2026-12-13).

The texts are drafts written from what the application does. **The owner must review them before they are published.** A published version on the legal site cannot be edited or deleted.

### 5.1 Files

All in `resources/legal/solvekit/` in this repository:

| File | Policy slug | URL after publishing |
|---|---|---|
| `privacy-policy.md` | `solvekit-privacy` | `https://legal.duodev.in/products/solvekit/privacy-policy` |
| `terms-of-service.md` | `solvekit-terms` | `https://legal.duodev.in/products/solvekit/terms-of-service` |
| `cookies-policy.md` | `solvekit-cookies` | `https://legal.duodev.in/products/solvekit/cookies-policy` |
| `disclaimer.md` | `solvekit-disclaimer` | `https://legal.duodev.in/products/solvekit/disclaimer` |

Each file starts with a header block between two `---` lines (slug, URL slug, title, short title, type, version, hierarchy notice). Everything below the header is the policy text, already in the format the legal admin accepts: a line starting with `## ` begins a section, `{#id}` at the end of a heading sets the section's link, and the text uses `**bold**`, `[links](https://…)`, `•` bullet lines and pipe tables.

### 5.2 Create the product

The legal site has no SolveKit product, and its admin area has no "create product" page: the existing products came from its seeder (`resources/data/products/*.json`). How the later `ripple` product was added is not recorded in the legal app's source. **Ask the owner which method to use.** If the owner approves creating it directly, this is the equivalent one-off command (it does nothing if the product already exists):

```bash
docker exec legal php artisan tinker --execute '
App\Models\Product::query()->firstOrCreate(["slug" => "solvekit"], [
    "name" => "SolveKit",
    "tagline" => "Free online calculators and converters",
    "description" => "A free website with calculators and unit converters for finance, math, physics, health, construction, cooking and everyday life.",
    "website" => "https://solvekit.duodev.in",
    "icon" => "calculator",
    "type" => "Free Web Platform",
    "features" => [],
    "overview" => [],
    "is_active" => true,
    "sort_order" => App\Models\Product::query()->max("sort_order") + 1,
]);'
```

Never run `db:seed` on the legal app for this.

### 5.3 Create and publish each policy

For each of the four files, signed in to `https://legal.duodev.in/admin` as staff with the `policies.manage` permission:

1. **Policies → Create.** Product: SolveKit. From the file's header, enter `slug` as **Id**, `url_slug` as **URL**, then the title and short title. The form has no field for the header's `hierarchy_notice`: the seeded policies keep that sentence in the policy's `meta` column, which the admin does not edit. Ask the owner whether it should be added for SolveKit; the policy texts already say they are read together with the common policies.
2. **Requires consent:** recommended **off** for all four. SolveKit has no sign-in, so there is nobody to ask. This is the owner's decision.
3. **New version.** Version `1.0`. Paste everything below the header block as the text. Save the draft and read the preview.
4. **Publish** with the effective date the owner chooses.

Then check each URL in the table in 5.1 returns 200.

## 6. Turn on the legal links in SolveKit

**Not done yet** (2026-12-13; waits for section 5).

Do this only after the four pages in section 5 are live. Until then the footer shows no legal links, by design.

Add to `/opt/docker/apps/solvekit/src/.env`:

```dotenv
LEGAL_PRIVACY_URL=https://legal.duodev.in/products/solvekit/privacy-policy
LEGAL_TERMS_URL=https://legal.duodev.in/products/solvekit/terms-of-service
LEGAL_COOKIES_URL=https://legal.duodev.in/products/solvekit/cookies-policy
LEGAL_DISCLAIMER_URL=https://legal.duodev.in/products/solvekit/disclaimer
```

Config is cached on this server, so rebuild it:

```bash
docker exec solvekit php artisan optimize
curl -s https://solvekit.duodev.in/ | grep -c 'legal.duodev.in/products/solvekit'    # 4
```

## 7. Owner decisions and follow-ups

| # | Item | Why it matters |
|---|---|---|
| 1 | Review the four legal drafts before publishing. | They state facts about data handling, including DD Management's retention (contact messages deleted after 24 months, anonymous reporters' details erased a year after an item closes). SolveKit's own copies of forms and the star ratings are kept with no automatic deletion: decide periods, then state them in the Privacy Policy or add pruning. |
| 2 | Decide how the SolveKit product is created on the legal site (section 5.2). | No admin page exists for it. |
| 3 | Decide whether consent is required for the SolveKit policies (section 5.3). | Recommended off. |
| 4 | Set up Google's consent message in AdSense (Privacy & messaging) for visitors in the EEA, the UK and Switzerland. | SolveKit shows no cookie consent prompt of its own. Google requires a certified consent message to serve personalised ads to those visitors. This is configured in the AdSense account, not in code. |
| 5 | Set `ADSENSE_PREVIEW=false` in production. | It has no effect while ads are enabled, but if ads were ever switched off, every visitor would see grey placeholder boxes. |
| 6 | Regenerate `public/images/og-image.jpg` and `twitter-image.jpg` when the calculator count changes a lot. | The image shows "3,329 free calculators". The pages themselves always show the live count. |
| 7 | Remove `node_modules` on the host after the build. | `SERVER_SETUP.md` lists solvekit under housekeeping item H3. The commands in section 4.2 already do this. |
| 8 | Choose the SolveKit ticket prefix in DD Management (section 3). | It appears in every reference visitors see (`SK-BUG-12`). |
| 9 | Decide what happens to the contact messages, bug reports and feature requests stored before this release. | They are kept and marked `local_only`; their admin pages are gone. Contact messages can be sent to DD Management (set them to `pending` and run `submissions:deliver --older-than=0`), exported, or deleted. Bug reports and feature requests can no longer be sent from SolveKit (G-07): export or delete them, or file them on DD Help by hand. |
| 10 | Add `Sitemap: https://solvekit.duodev.in/blog/sitemap.xml` to `public/robots.txt` once the blog has posts. | Search engines then find the posts. It is not added yet because the address is a 404 while there is no token. |
