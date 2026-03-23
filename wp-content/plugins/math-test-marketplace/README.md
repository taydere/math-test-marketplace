# Math Test Marketplace

A production-ready WordPress plugin + theme for selling downloadable printable math tests via Easy Digital Downloads and Stripe.

---

## Architecture Overview

### Why EDD Downloads (not a custom CPT)?

The `download` post type from Easy Digital Downloads is used as the base purchasable object. Custom taxonomies (`math_subject`, `math_unit`, `math_difficulty`) and meta fields are registered on top of it.

**Benefits:**
- EDD's full checkout, file delivery, receipt emails, and download limits work out of the box
- No duplicate post → download sync logic
- Admin UI for pricing and file attachment is already built by EDD
- EDD's secure download URLs work natively

Custom CPT approach was considered but rejected — it would require building a parallel commerce layer for no gain.

---

## Plugin Structure

```
math-test-marketplace/
├── math-test-marketplace.php     Main plugin file, constants, bootstrap
├── uninstall.php                 Cleanup on uninstall
├── includes/
│   ├── class-mtm-loader.php      Singleton loader, wires all classes
│   ├── class-mtm-taxonomies.php  Registers math_subject / unit / difficulty + SEO URLs
│   ├── class-mtm-meta-fields.php Meta boxes on download CPT
│   ├── class-mtm-edd-integration.php  EDD hooks, price defaults, file helpers
│   ├── class-mtm-seo.php         wp_head SEO, OG tags, JSON-LD Product schema
│   ├── class-mtm-related-tests.php    Related test queries
│   └── class-mtm-seed-data.php   6 sample download posts with full meta
├── admin/
│   ├── class-mtm-admin.php       Admin menu, seed data button
│   ├── class-mtm-csv-importer.php  Bulk CSV import
│   ├── class-mtm-generator.php   Programmatic test generator + WP-CLI
│   └── views/
│       ├── import-page.php
│       └── generator-page.php
├── assets/
│   ├── css/admin.css
│   └── js/admin.js
└── sample-data/
    └── sample-tests.csv
```

---

## Theme Structure

```
math-test-theme/
├── style.css                     Theme header (styles in assets/css/)
├── functions.php                 Asset enqueueing, inc loading
├── inc/
│   ├── theme-setup.php           Theme support, nav menus
│   └── template-functions.php   Template helpers (mtm_* functions)
├── front-page.php                Homepage
├── single-download.php           Product page (most important)
├── archive-download.php          All tests archive
├── taxonomy-math_subject.php     Subject hub (e.g. /algebra-1/)
├── taxonomy-math_unit.php        Unit archive
├── taxonomy-math_difficulty.php  Difficulty archive
├── search.php                    Search results
├── page.php                      Generic page
├── index.php                     Fallback
├── 404.php                       Not found
├── header.php / footer.php
├── template-parts/
│   ├── content-download.php      Test card (archive/loop)
│   ├── content-archive-download.php  Archive card (delegates to above)
│   ├── related-tests.php         Related tests section
│   ├── faq.php                   FAQ accordion + JSON-LD FAQPage
│   ├── trust-badges.php          Trust badge strip
│   └── preview-questions.php     Sample questions section
└── assets/
    ├── css/style.css             Complete stylesheet (~700 lines)
    └── js/main.js                Mobile nav, smooth scroll, FAQ toggle
```

---

## Installation

### Prerequisites

- WordPress 6.4+
- PHP 8.3
- MariaDB 11.4 (or MySQL 8.0+)
- Nginx
- [Easy Digital Downloads](https://easydigitaldownloads.com/) (free version) — install and activate first
- [EDD Stripe Payment Gateway](https://easydigitaldownloads.com/downloads/stripe-gateway/) — official EDD Stripe extension

### Steps

1. **Upload files**
   ```bash
   # Copy plugin
   cp -r math-test-marketplace /var/www/html/wp-content/plugins/

   # Copy theme
   cp -r math-test-theme /var/www/html/wp-content/themes/
   ```

2. **Activate in WordPress admin**
   - Plugins → Easy Digital Downloads → Activate
   - Plugins → Math Test Marketplace → Activate
   - Appearance → Themes → Math Test Theme → Activate

3. **Set permalink structure**
   - Settings → Permalinks → Post name (`/%postname%/`) → Save

4. **Configure EDD**
   - Downloads → Settings → General:
     - Store Name, currency (USD)
     - **Disable** "Require Login" to allow guest checkout
   - Downloads → Settings → Emails: configure from email
   - Downloads → Settings → Misc → Download Method: "Forced" (secure)

5. **Configure Stripe**
   - Install EDD Stripe extension
   - Downloads → Settings → Payments → Stripe
   - Enter Publishable Key + Secret Key (from Stripe dashboard)
   - Enable Test Mode for development; disable for production

6. **Install seed data**
   - Go to Math Tests → Seed Data in wp-admin
   - Click "Install Sample Tests"
   - 6 sample tests will be created with taxonomy terms

7. **Flush rewrite rules**
   - Settings → Permalinks → Save Changes (this flushes rules)
   - Or run: `wp rewrite flush`

---

## URL Structure

| URL | What it shows |
|-----|---------------|
| `/` | Homepage |
| `/algebra-1/` | Subject hub archive |
| `/algebra-1/algebra-1-unit-1-linear-equations-test/` | Single product page |
| `/unit/unit-1/` | Unit archive |
| `/difficulty/medium/` | Difficulty archive |
| `/downloads/` | All tests archive (EDD default) |

**How SEO URLs work:**

The plugin registers dynamic rewrite rules on `init` that map `^(algebra-1|geometry|...)/(slug)/?$` to the `download` post. The `post_type_link` filter returns the SEO-friendly URL as the canonical permalink. Run `wp rewrite flush` after adding new subject terms.

---

## Bulk Import (CSV)

1. Go to **Math Tests → Import Tests** in wp-admin
2. Download the sample CSV to see the correct format
3. Prepare your CSV with these columns:

```
title, slug, subject, unit, difficulty, grade_range, course_level,
num_questions, includes_answer_key, includes_worked_solutions,
short_description, intro_content, preview_questions,
seo_title, meta_description, price, tags
```

**Column notes:**
- `subject`: use the term slug, e.g. `algebra-1`, `geometry`
- `unit`: use the term slug, e.g. `unit-1`, `unit-5`
- `difficulty`: `easy`, `medium`, or `hard`
- `includes_answer_key` / `includes_worked_solutions`: `1` or `0`
- `price`: numeric, e.g. `0.99`
- `preview_questions`: HTML is supported; use `&lt;` for `<` in CSV cells, or wrap in quotes
- `slug`: optional; if blank, WordPress generates from title
- If a download with the same slug already exists, it will be **updated** (not duplicated)

4. Upload and click **Import**
5. Review the success/error report

---

## Programmatic Generator

1. Go to **Math Tests → Generate Tests** in wp-admin
2. Select subjects, unit range, and difficulties
3. Click **Generate** — posts are created for every combination
4. Posts are created as **draft** by default — review and publish

**Example:** Algebra 1 × Units 1–10 × Easy/Medium/Hard = 30 posts generated.

**WP-CLI** (if on server):
```bash
wp mtm generate --subject="algebra-1" --units=1-10 --difficulties="easy,medium,hard"
wp mtm generate --subject="geometry" --units=1-8 --difficulties="medium,hard"
wp mtm seed    # install sample data
```

---

## File Handling

### How files are attached to a download

EDD stores download files in the `edd_download_files` post meta as a serialized array. Each file entry has:
- `name`: display name (e.g. "Test PDF")
- `file`: URL to the file
- `condition`: `all` (all purchasers get access)

**Three files per test product:**
1. `*-test.pdf` — the printable test
2. `*-answer-key.pdf` — answer key
3. `*-solutions.pdf` — worked solutions (optional)

### Where files should live

**Production (secure):**

Store PDF files **outside the webroot** or in a protected directory. Recommended path:
```
/var/www/math-tests-files/   ← outside web root
```

Or inside webroot but protected via Nginx:
```
/var/www/html/wp-content/uploads/math-tests/
```

Add this to your Nginx config to block direct access:
```nginx
location ~* /wp-content/uploads/math-tests/ {
    internal;
    # EDD serves these via PHP — deny direct browser access
}
```

EDD uses token-based signed URLs for download links, so direct URLs are not guessable. For maximum security, use the Nginx `internal` directive above.

**Uploading files:**

Option A — WordPress Media Library:
1. Upload PDF to Media Library
2. Copy the URL
3. In the download edit screen, paste URL into EDD's "Download Files" section

Option B — CSV import:
- In the CSV, specify `file_test_url`, `file_answer_key_url`, `file_solutions_url` columns (full URLs to already-uploaded files)

Option C — Manual (development):
- Place PDFs in `/wp-content/uploads/math-tests/`
- The seed data uses `home_url('/wp-content/uploads/math-tests/[slug].pdf')` as placeholder URLs

---

## Meta Fields Reference

All custom meta is stored with `_mtm_` prefix on the `download` post type:

| Meta Key | Type | Description |
|----------|------|-------------|
| `_mtm_short_description` | string | One-line description (archive cards) |
| `_mtm_intro_content` | HTML | Long description / About section |
| `_mtm_preview_questions` | HTML | Sample questions (crawlable, rendered on page) |
| `_mtm_seo_title` | string | Override `<title>` tag |
| `_mtm_meta_description` | string | Meta description tag |
| `_mtm_canonical_slug_override` | string | Custom canonical URL path |
| `_mtm_grade_range` | string | e.g. "Grades 8–9" |
| `_mtm_course_level` | string | e.g. "Algebra 1 – Common Core" |
| `_mtm_num_questions` | int | Number of questions |
| `_mtm_includes_answer_key` | "1"/"0" | Answer key included |
| `_mtm_includes_worked_solutions` | "1"/"0" | Worked solutions included |
| `edd_price` | float | EDD price (e.g. `0.99`) |
| `edd_download_files` | serialized | EDD file array |

---

## Nginx Configuration

### Permalink rewrites

WordPress requires this in your Nginx server block:

```nginx
server {
    listen 443 ssl;
    server_name yourdomain.com;

    root /var/www/html;
    index index.php;

    # WordPress rewrites — REQUIRED
    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 300;
    }

    # Block direct access to protected upload directories
    location ~* /wp-content/uploads/math-tests/ {
        deny all;
        return 404;
    }

    # Block XML-RPC if not needed
    location = /xmlrpc.php { deny all; }

    # Static assets — long cache
    location ~* \.(css|js|woff2?|png|jpg|svg|ico|gif|webp)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Security headers
    add_header X-Frame-Options SAMEORIGIN;
    add_header X-Content-Type-Options nosniff;
    add_header Referrer-Policy strict-origin-when-cross-origin;

    ssl_certificate     /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;
}

# HTTP → HTTPS redirect
server {
    listen 80;
    server_name yourdomain.com;
    return 301 https://$host$request_uri;
}
```

---

## Redis Object Cache

1. **Install Redis server:**
   ```bash
   sudo apt install redis-server
   sudo systemctl enable --now redis-server
   ```

2. **Install WP Redis plugin** (Pantheon's drop-in or Redis Object Cache plugin):
   ```bash
   wp plugin install redis-cache --activate
   wp redis enable
   ```
   Or manually install the `object-cache.php` drop-in.

3. **Configure in `wp-config.php`:**
   ```php
   define( 'WP_REDIS_HOST', '127.0.0.1' );
   define( 'WP_REDIS_PORT', 6379 );
   define( 'WP_REDIS_TIMEOUT', 1 );
   define( 'WP_REDIS_READ_TIMEOUT', 1 );
   define( 'WP_REDIS_DATABASE', 0 );
   ```

4. **Verify:**
   ```bash
   wp redis status
   ```

---

## Staging Workflow

1. Clone production database to staging:
   ```bash
   wp db export prod.sql
   # Import to staging and search-replace domain
   wp search-replace 'https://yourdomain.com' 'https://staging.yourdomain.com' --all-tables
   ```

2. In staging, use **Stripe Test Mode** — keys prefixed `sk_test_` and `pk_test_`

3. Test the full purchase flow with Stripe test card `4242 4242 4242 4242`

4. Deploy to production by syncing files and pushing database changes (not the full DB — use migration scripts for schema changes)

---

## Production Deployment Checklist

- [ ] PHP 8.3 active
- [ ] MariaDB 11.4 active
- [ ] Nginx permalink config in place
- [ ] SSL certificate installed (Let's Encrypt)
- [ ] WordPress `WP_DEBUG` set to `false`
- [ ] `WP_DEBUG_LOG` set to `false`
- [ ] Redis object cache enabled and connected
- [ ] EDD Stripe keys set to **Live** mode (not test)
- [ ] EDD "Require Login" is **disabled** (guest checkout)
- [ ] EDD "Download Method" set to "Forced" (secure)
- [ ] Math test PDF files uploaded and file URLs set in EDD
- [ ] Upload directory `/wp-content/uploads/math-tests/` blocked from direct access via Nginx
- [ ] Backups configured (daily — database + files)
- [ ] `wp rewrite flush` run after activation
- [ ] Seed data installed (or real content imported via CSV)
- [ ] SEO sitemap confirmed at `/wp-sitemap.xml` or via Yoast/RankMath
- [ ] Google Search Console site verified
- [ ] Stripe webhook endpoint configured if using EDD Stripe webhooks

---

## Security Notes

- All admin forms use WordPress nonces (`wp_nonce_field` / `wp_verify_nonce`)
- All user input is sanitized (`sanitize_text_field`, `wp_kses_post`, `intval`, etc.)
- All template output is escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`)
- Stripe secret keys should only be in EDD settings (encrypted in DB), never in code
- `wp-config.php` should be outside the webroot if possible
- The uploads directory should not allow PHP execution (Nginx config above blocks this)
- EDD's download links are time-limited tokens — they do not expose raw file URLs

---

## Local Development

Recommended setup with [LocalWP](https://localwp.com/) or `docker-compose`:

1. Install WordPress locally
2. Install EDD (free) from WordPress.org
3. Copy plugin and theme into `wp-content/`
4. Activate both
5. Settings → Permalinks → Post name → Save
6. Math Tests → Seed Data → Install Sample Tests
7. For Stripe in local dev: use EDD Stripe in test mode

**WP-CLI shortcuts:**
```bash
wp plugin activate easy-digital-downloads math-test-marketplace
wp theme activate math-test-theme
wp rewrite flush
wp eval 'MTM_Seed_Data::install();'
```

---

## EDD Settings Summary

| Setting | Value |
|---------|-------|
| Downloads → Settings → General → Require Login | **OFF** (guest checkout) |
| Downloads → Settings → General → Default Price | `0.99` |
| Downloads → Settings → Misc → Download Method | **Forced** |
| Downloads → Settings → Payments → Active Gateway | **Stripe** |
| Stripe → Test Mode | ON for dev, OFF for production |

---

## Support & Customisation

- Preview questions are stored as raw HTML in `_mtm_preview_questions` — edit directly in the meta box or via CSV import
- FAQs can be filtered per-post using the `mtm_faq_items` filter hook
- Related tests query is in `MTM_Related_Tests::mtm_get_related_tests()` — override by filtering `mtm_related_tests_args`
- SEO title/description output is in `MTM_SEO` — compatible with Yoast SEO (the plugin checks if Yoast is active and defers to it)
