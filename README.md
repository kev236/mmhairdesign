# MM hair design – website + CMS

Website for MM hair design (Oosterhout) with a built-in admin panel at `/admin`.
Editorial design in black · white · gold: full-screen photo hero, scrolling service strip, service cards with prices,
before/after slider, auto-scrolling portfolio, reviews, a gold call-to-action band and a contact section with live opening hours.

- **Live website (with admin):** PHP hosting such as **Strato** – see "Installing on Strato" below.
- **Preview for clients:** the `preview/` folder is a static snapshot of the site, deployed automatically to **Vercel** on every push.
  It uses the default content, and its photos are loaded from the live site. The admin only works on PHP hosting.

**Requirements:** PHP 8.1+ with `pdo_sqlite` and GD (Strato has both). No MySQL database needed.

---

## Installing on Strato (step by step)

You need FileZilla and your Strato **SFTP login** (Strato account → your hosting package → SFTP access).

1. **Back up the old site.** Download everything in the folder your domain points to.
2. **Clean up, keeping the photos.** Delete the old website files on the server, **but keep** the `uploads/` folder and `assets/images/about.jpg`.
3. **Upload the new site.** Upload everything from this repository **except** `preview/`, `tools/`, `vercel.json` and `.git`.
   In FileZilla turn on *Server → Force showing hidden files* so the `.htaccess` files are uploaded too.
4. **Create your login.** Make a text file `setup-code.txt` with a code you make up (at least 8 characters, e.g. `MM-STUDIO-2027`) and upload it into the `data/` folder.
   Open **mmhairdesign.nl/admin**, enter that code and choose your username and password. The code file is deleted automatically afterwards.
   *(The code file is never stored in Git – this repository is public.)*
5. **HTTPS.** Make sure the free SSL certificate is active in your Strato account, then remove the `#` in front of the 6 lines at the bottom of `.htaccess`.
   Test http://mmhairdesign.nl and http://www.mmhairdesign.nl – both should go to https://mmhairdesign.nl. If you see an error, put the `#` back.
6. **Fill in the website** (dashboard checklist): prices, real opening hours, full street address, contact details, a few reviews + Google review link,
   optionally a before & after photo pair, and **Gallery → Create previews now** (makes the old photos load fast on phones).
7. **Fonts on your own server (privacy/AVG).** Download *Libre Baskerville* and *Raleway* from fonts.google.com and upload the `.ttf` files to `assets/fonts/`.
   The site switches over automatically (see `assets/fonts/README.txt`).
8. **Tell Google.** In Google Search Console add `mmhairdesign.nl` and submit `https://mmhairdesign.nl/sitemap.php`.

**Forgot the password?** Upload a new `data/setup-code.txt`, open `/admin`, click *Reset login with setup code*.

| Problem | Fix |
|---|---|
| "500 Internal Server Error" after step 5 | Put the `#` back – SSL is not active yet |
| Blank page / PHP error | The site needs PHP 8.1+ – ask Strato which version your package runs |
| Photo upload fails | In FileZilla set `data/` and `uploads/` to permission `755` (or `775`) |

---

## What the owner manages in /admin

| Section | What it does |
|---|---|
| **Dashboard** | Setup checklist, last 7 days at a glance, quick actions |
| **Statistics** | Visits, WhatsApp/call/email/social taps, languages – cookie-free, no IP addresses stored |
| **Services & prices** | Categories and treatments, prices, durations, show/hide, drag to reorder, 3 languages. Cards show "From €…" automatically |
| **Gallery** | Upload (auto-resized), reorder, hide, descriptions, choose top / About / before / after photo |
| **Reviews** | Real client reviews with stars + "Leave a review on Google" button |
| **Texts** | Every text in NL / EN / PL (hero, scrolling strip, about, quote, key figures, call to action…) |
| **Opening hours** | Weekly hours + holidays; live "Open now / Closed" badge on the site |
| **Settings** | Contact details, announcement bar, accent colour, photos, link-preview photo, login, backup |

## Running on Vercel (website + admin)

The same code runs on Vercel. `vercel.json` sends every page through `api/index.php`
(PHP runtime `vercel-php`); CSS, JS and images are served directly.

Vercel keeps no files between requests, so it needs two storage add-ons, connected in the
Vercel dashboard (project → **Storage**):

| What | Add | Sets |
|---|---|---|
| Texts, prices, hours, reviews, logins | **Neon** (Postgres) | `DATABASE_URL` |
| Uploaded photos | **Blob** (public), with *read-write token* ticked | `BLOB_READ_WRITE_TOKEN` |

And one environment variable (project → Settings → Environment Variables):

- `ADMIN_SETUP_CODE` – a code you make up (8+ characters). Needed once to create the admin
  login at `/admin/`. Each code works only once; set a new one (and redeploy) to reset a forgotten login.

Optional: `SITE_URL` (e.g. `https://mmhairdesign.nl`) once the real domain points to Vercel.

After adding these, **redeploy**. The database fills itself with the content on the first visit.
Photos from the old website keep loading from mmhairdesign.nl until they are replaced.

Without Postgres the site falls back to SQLite in `data/` (classic hosting / local testing).

## Files

```
index.php            the website (one page)
admin/               the CMS
inc/                 core code, all default texts (text_schema.php), first-run content (seed.php)
assets/              CSS, JS, icons, fonts/ (put the font files here)
track.php            receives the anonymous statistics pings
sitemap.php, robots.txt, site.webmanifest
data/                database + setup code (private, not in Git)
uploads/             photos (on the hosting, not in Git)
tools/build-preview.php   builds preview/ for Vercel
preview/             static client preview (Vercel)
```
