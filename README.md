# Mochi: our private photo home

A private photo app for two people. All your pictures in one place, a day counter since you got together, love notes, surprises that unlock on a date, slideshows, and a backup button.

It is plain PHP + MySQL (the same stack as XAMPP), so there is nothing to compile.

## What is inside

- **Home**: today’s memory as an instant print, days together, next anniversary, next day milestone (100, 500, 1000…), “on this day” photos, latest note.
- **Videos**: add MP4, MOV or WEBM next to your photos (up to 512 MB each by default). They show a ▶ cover in the timeline, play in the viewer and in the slideshow, and need no setup. MP4 (H.264) plays everywhere.
- **Photos**: timeline grouped by month, search (captions, places, dates), filters for your hearts and photos you both loved, select many to move or delete.
- **Viewer**: swipe, double-tap to heart, captions, place, date, notes on each photo, download the original.
- **Albums** and **Places**.
- **Love notes**: write to each other. Seal a note so it opens on a date you choose; she sees a sealed envelope with a countdown.
- **Surprise photos**: when you upload, choose “Make it a surprise”. The photos are hidden from her (even from direct links) until the time you pick.
- **Slideshow** with your own music file, shuffle, full screen.
- **Two logins**, passwords hashed, login attempts limited.
- **Offline**: pages and photos you have opened stay on the phone. Hearts, notes, captions and uploads made without internet are saved and sent when it is back (see “Using it on her phone”).
- **Backup**: one zip with every photo, video and a database file, or a lighter one without the original videos (Settings).
- Two looks: **Safelight** (dark) and **Daylight** (light). Switch in Settings.

## Set it up on your computer (XAMPP)

1. Install XAMPP and start **Apache** and **MySQL** in the XAMPP control panel.
2. Copy the `mochi` folder into `C:\xampp\htdocs\`.
3. Open **http://localhost/mochi/** in your browser. You will land on the setup page.
4. Enter your names, the day you got together, and a password for each of you. Press **Create our space**.
5. Log in and add your first photos.

If your MySQL has a password (the XAMPP default is empty), create `includes/config.local.php` from the example file first.

## Using it on her phone

Phones only allow offline mode and “Install app” on **https** addresses. You have three options:

1. **Online hosting (recommended).** Upload the folder to any PHP + MySQL host that offers free HTTPS (most shared hosts do). Create a database in the host’s panel, copy `includes/config.local.example.php` to `includes/config.local.php` and put its details there, then open `login.php` (the first visit sets up your space). This is the only option that works from anywhere, any time.
2. **Your PC at home, same Wi-Fi.** Find your PC’s address (for example `http://192.168.1.20/mochi/`) and open it on her phone while connected to the same Wi-Fi. Everything works except offline mode and installing, because the address is not https. The PC must be on.
3. **Your PC from anywhere**, using a tunnel service that gives you an https address. This works, but the PC must stay on.

Once you have an https address, on her phone: Android Chrome → menu → **Install app**. iPhone Safari → Share → **Add to Home Screen**. Then Settings → **Save my hearts for offline** keeps her favorite photos on the phone.

## Photo sizes

- XAMPP allows about 40 MB per photo by default. Rename `.htaccess.example` to `.htaccess` to raise it. If you get a server error after that, delete the `php_value` lines in `.htaccess` and set `upload_max_filesize` and `post_max_size` in `php.ini`.
- Some hosts only allow 2–8 MB. The app shrinks larger photos in the browser before sending them, so uploads still work.
- iPhone HEIC photos are not supported by the server. On the iPhone: Settings → Camera → Formats → **Most Compatible**. (Photos picked through Safari are usually converted automatically.)
- Each photo is stored three times: the original, a 1800 px version for viewing and a small thumbnail.

## Backup and restore

Settings → **Download backup** gives a zip with `database.sql` and all photos. To restore: import `database.sql` in phpMyAdmin, copy `uploads/original`, `uploads/medium` and `uploads/thumb` from the zip into the app’s `uploads/` folder. `RESTORE.txt` inside the zip repeats this. Keep a copy somewhere other than the computer that runs the app.

## Privacy and safety

- Photos are not in a public folder. They are served through `media.php`, which checks that you are logged in.
- Surprise photos and sealed notes are filtered on the server, so the hidden content is never sent to her device before it unlocks.
- Passwords are hashed, forms are protected against forged requests, and uploads are checked by their real file type.
- `uploads/`, `data/` and `includes/` have an `.htaccess` that blocks direct access. If you run Nginx instead of Apache, block those three folders in the server config.
- Logging out removes the offline copies from that device.
- `install.php` just redirects to the login page; setup happens there.

## Problems

| What you see | What to do |
|---|---|
| Setup says it cannot reach the database | Start MySQL in XAMPP, check `includes/config.php` |
| “Too many tries” on login | Wait 15 minutes |
| Photos upload but thumbnails are missing | Enable the `gd` extension in `php.ini` (`extension=gd`) and restart Apache |
| Dates are wrong | Set `APP_TZ` in `includes/config.php` |
| Old design after an update | Change `APP_VERSION` in `includes/config.php` |

## Files

```
index.php  home.php  gallery.php  albums.php  places.php  notes.php
upload.php slideshow.php settings.php login.php logout.php install.php
api.php  media.php  backup.php  manifest.php  sw.js  offline.html
includes/   config, database, login, image handling, layout
assets/     css, js, icons
uploads/    your photos (created automatically, private)
data/       login sessions (private)
```


## Where is everything? (code map)

Read these in order if you want to understand the code:

1. `includes/config.php`: settings (database, timezone).
2. `includes/bootstrap.php`: the helpers every page uses (database, login, security).
3. A page such as `home.php`: it loads the helpers, checks you are logged in, asks the database for data, then prints HTML.
4. `assets/js/*.js`: the JavaScript for each page (one file per page, plus `app.js` for shared parts).
5. `api.php`: the JavaScript calls this for actions like hearting a photo. It returns data, not a page.

How a page works: **page.php** (PHP gets the data) -> **includes/layout.php** (prints the header and menu) -> **assets/js/page.js** (makes it interactive) -> **api.php** (saves changes).

Private settings (database password, Gmail App Password) go in `includes/config.local.php`, never in the other files.

## Publishing on GitHub

- GitHub stores the **code**. GitHub Pages cannot run PHP, so the app itself must run on a PHP + MySQL host (XAMPP at home, or free hosting such as InfinityFree).
- Your private files are **not** in the repo (see `.gitignore`): `includes/config.local.php` (passwords), `uploads/` (photos and videos), and `data/` (sessions).
- To run your copy, create `includes/config.local.php` from `includes/config.local.example.php`. To use Apache settings, rename `.htaccess.example` to `.htaccess`.
- **Never** upload `config.local.php`. If you ever do by mistake, change your database and Gmail App Passwords right away.
