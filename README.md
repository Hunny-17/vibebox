# Vibebox 4.0 | Social Listening

Self-hosted music streaming web application built with vanilla PHP and MySQL.

## Offline audio analysis

Run from the project root with PHP CLI, FFmpeg and FFprobe available locally:

```sh
php app/tools/analyze_audio.php --track=song_filename.mp3
php app/tools/analyze_audio.php --track=song_filename.mp3 --waveform
php app/tools/analyze_audio.php --limit=20
```

The analyzer reads MP3/WAV files without modifying them and writes the private
`storage/audio-quality.json` manifest. `--dir` and `--manifest` can point at an
isolated library; `--force` retries a previously scanned file. Playback never
runs FFmpeg. The server matches the manifest against the stored filename, size
and modification time; a deployment that changes file timestamps will bypass
analysis until the manifest matches the host files. Do not publish the manifest
under `public/`. Album normalization is unavailable without album-wide measurements.

## Features

- User authentication (register, login, remember me, password reset via email)
- Song browsing with search, mood filter, and sort
- Audio playback with HTML5 player
- Favorites management
- Playlist creation and management
- Listening history tracking
- User profile management (change username, password, delete account)
- Admin panel (manage songs, users, ban/unban, toggle roles)
- Dark/light theme toggle
- Responsive design
- Community feed, Music Profile, Favorite DNA, Discover People, Taste Match and notifications
- Timestamp comments and 15-second reposts; waveform data is optional

## Requirements

- PHP 8.1+ with PDO MySQL and mbstring
- MySQL / MariaDB
- Apache with mod_rewrite
- Composer

## Installation

1. Clone the repository into your web root (e.g., `htdocs/vibebox`)
2. Copy `.env.example` to `.env` and edit database/SMTP credentials:
   ```
   cp .env.example .env
   ```
3. Create a MySQL database named `vibebox` (or your preferred name):
   ```
   mysql -u root -p -e "CREATE DATABASE vibebox CHARACTER SET utf8mb4"
   mysql -u root -p vibebox < vibebox.sql
   ```
4. Install Composer dependencies:
   ```
   composer install
   ```
5. Make sure Apache has `AllowOverride All` for the project directory
6. Access the app at `http://localhost/vibebox`

## Enabling Social Listening

Use a maintenance window. Set `AUTO_MIGRATE=false` for controlled upgrades.
Back up the database first, verify the dump by restoring it into an isolated
instance, and compare schema and data. Do not rerun migrations already installed.
For a fresh database, import these SQL files into the same database in order
using phpMyAdmin or the MariaDB client (the redirection examples above use cmd or Bash):

1. `migrations/20261213_listening_foundation.sql`
2. `migrations/20261213_smart_library.sql`
3. `migrations/20261213_vibeintelligence.sql`
4. `migrations/20261220_social.sql`

For an up-to-date 3.3.2 database with the first three migrations, apply only
step 4. Verify eight new `vb_social_*` tables and unchanged existing data.
Sign in and open `/community` under the configured base URL. Sharing is opt-in.
Run the waveform command once per catalog basename, not on unrelated uploads.
Keep the manifest private. Reverting the social schema with
`migrations/rollback/20261220_social.sql` deletes social data; back it up first.
MariaDB DDL is not transactional.

## Security

- SMTP credentials are stored in `.env` (not committed to Git)
- CSRF protection on all POST forms
- Rate limiting on login, registration, and password reset
- Session regeneration on login and password changes
- Remember tokens are hashed before database storage
- Passwords hashed with bcrypt

## Default Setup

- Register a new account through the web interface
- The first registered user will have `user` role
- Promote a user to admin via the database:
  ```sql
  UPDATE users SET role = 'admin' WHERE email = 'listener@example.invalid';
  ```
