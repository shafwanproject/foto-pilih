# foto-pilih

A photo selection gallery for photographers. Clients pick their favorite shots from a single private link, and the photographer receives a clean list of choices, edits them, and delivers the final photos on the same link. Photos stay in the photographer's own Google Drive.

I built this after hiring photographers myself. The usual routine was to open a Drive folder, write down photo numbers, switch to WhatsApp, and type them out one by one. That is slow, easy to get wrong, and leaves nobody sure how many edited photos are left in the package.

<!-- Add a short screen recording or GIF here once you have one -->

## Screenshots

| Client gallery | Full-size viewer | Photographer dashboard |
| --- | --- | --- |
| ![Client gallery](docs/screenshots/gallery.png) | ![Viewer](docs/screenshots/viewer.png) | ![Dashboard](docs/screenshots/dashboard.png) |

## How it works

```
Photographer                         Client
------------                         ------
1. Creates a project, picks a
   package (edit quota)
2. Pastes a Google Drive folder
   link, photos are imported
3. Sends one gallery link  ------->  4. Opens the link (no account needed)
   through WhatsApp                  5. Browses, picks photos, adds notes,
                                        sees the remaining quota live
6. Gets an email and a list  <-----  6. Submits, and the choices are locked
   (copy file names or CSV)
7. Edits the photos, pastes the
   edited folder, marks it done
                           ------->  8. Downloads the results one by one
                                        or as a single ZIP
```

## Features

**For photographers**
- Packages with an edit quota (for example Basic 15, Standard 25), copied into each project so later changes do not affect old projects
- Import photos by pasting a Google Drive folder link, without making the folder public
- One private gallery link per project, with a ready-made WhatsApp message
- Selection list with copy-to-clipboard and CSV export, handy for searching in Lightroom
- Email notification when a client submits
- Lock and unlock a submission if the client asks for changes
- Deliver edited photos from a second Drive folder and mark the project as done
- Dashboard with status counts, an "needs attention" list, and a status filter on the project list
- Studio branding: your studio name and an accent color appear on the client gallery

**For clients (no account, no login)**
- Masonry gallery that keeps each photo's original aspect ratio
- Full-size viewer with arrow keys, swipe, and neighbor preloading
- Live quota counter, enforced on the server as well
- Per-photo notes, saved automatically
- Choices are saved as a draft, so the page can be closed and reopened
- Download edited photos individually or as one streamed ZIP, with download markers and protection against repeated clicks

## Tech stack

- Laravel, Blade, Alpine.js, Tailwind CSS, Vite
- SQLite
- Google Drive API through OAuth (Laravel Socialite, read-only scope)
- ZipStream for streaming ZIP downloads

## Design notes

- Photos are never stored on the server, apart from cached thumbnails. Full files are streamed from Drive with the photographer's token.
- Drive tokens are encrypted at rest, and the app only requests read access.
- Client links use a random 48-character token. Edited results are only reachable once a project is marked done.
- Quota checks run in a database transaction with a row lock, so two quick taps cannot exceed the limit.
- Public endpoints are rate limited, with separate limits for thumbnails, selections, notes, and downloads.

## Getting started

**Requirements:** PHP 8.3 or newer, Composer, Node.js, and the PHP SQLite extension.

```bash
git clone https://github.com/shafwanproject/foto-pilih.git
cd foto-pilih

composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan migrate
```

On Windows, use `copy .env.example .env`. If the SQLite file does not exist, `php artisan migrate` offers to create it.

### Google Drive setup

1. In the [Google Cloud Console](https://console.cloud.google.com/), create a project and enable the **Google Drive API**.
2. Configure the OAuth consent screen as **External** and keep it in **Testing**. Add your own Google account as a test user.
3. Add the scope `https://www.googleapis.com/auth/drive.readonly`.
4. Create an **OAuth client ID** of type *Web application* with this redirect URI:
   `http://127.0.0.1:8000/google/callback`
5. Put the credentials in `.env`:

```env
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-client-secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/google/callback
```

### Run it

```bash
# terminal 1
npm run dev

# terminal 2
php artisan serve
```

Open the app at **http://127.0.0.1:8000**, not `localhost`. Google matches the redirect address exactly, and using a different host breaks the sign-in session.

Register an account, connect Google Drive from the dashboard, create a package and a project, then paste a Drive folder link. Emails are written to `storage/logs/laravel.log` by default (`MAIL_MAILER=log`), so no mail server is needed to try the app.

## Known limitations

- Built to run locally, with no hosted demo yet.
- While the Google app is in Testing mode, a Drive connection expires after about 7 days and has to be reconnected. Opening it to any photographer would require Google's app verification.
- Self-registration is open. A production setup should restrict who can create accounts.

## Custom work

Interested in a version for your own studio? Message me on Instagram: [@YOUR_INSTAGRAM](https://instagram.com/YOUR_INSTAGRAM)

## License

YOUR_LICENSE_SECTION
