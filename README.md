# MM hair design – website

A plain static website: HTML, CSS and JavaScript. No database, no admin, nothing to install.

| File | Page |
|---|---|
| `index.html` | Polish (the site opens in Polish) → `/` |
| `nl.html` | Dutch → `/nl` |
| `en.html` | English → `/en` |
| `404.html` | Page not found |
| `assets/css/site.css` | All styling |
| `assets/js/site.js` | Menu, price tabs, photo strip + lightbox, before/after slider, map, “open now” badge |

## Changing something

Open the HTML file of the language you want to change and edit the text. A change that applies
to every language (a price, a phone number, the opening hours) must be made in **all three** files.

- **Prices** – search for `€` in each file.
- **Opening hours** – the visible table *and* `window.MMHD` near the bottom of each file
  (that one drives the “Open now / Closed” badge).
- **Phone / WhatsApp / email** – search for `tel:`, `wa.me` and `mailto:`.
- **Photos** – the gallery and hero photos are loaded from `https://mmhairdesign.nl/uploads/…`.
  Before the old website is switched off, copy those photos into `assets/photos/` and replace
  `https://mmhairdesign.nl/uploads/` with `assets/photos/` in the three HTML files.

## Hosting

- **Vercel**: push to `main`; `vercel.json` gives clean addresses (`/nl`, `/en`).
- **Strato / any web host**: upload all files; `.htaccess` handles `/nl` and `/en`.
