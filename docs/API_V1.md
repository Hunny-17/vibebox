# Vibebox API v1

Base URL: `https://vibebox.freedev.app/api/v1`

All responses use JSON and `Cache-Control: no-store`. Successful responses use
`{"data": ...}` and failures use `{"error":{"code":"...","message":"..."}}`.

## Authentication

Create an account and request a verification email:

```http
POST /auth/register
Content-Type: application/json

{"username":"listener","email":"listener@example.com","password":"...","password_confirmation":"..."}
```

Valid registration requests return HTTP 202 with `data.accepted` and
`data.verification_required`, including if the email or username is already in use.
Continue through email verification and login.

Use `POST /auth/forgot-password` with `{"email":"listener@example.com"}` to
request a reset email. The endpoint always returns an accepted response for a
valid email shape so account existence is not disclosed.

Create a device token:

```http
POST /auth/login
Content-Type: application/json

{"email":"listener@example.com","password":"...","device_name":"Pixel 9"}
```

The returned `vb1_...` token is shown once. Store it in the platform secure
keychain and send it on protected requests:

```http
Authorization: Bearer vb1_...
Accept: application/json
```

Tokens expire after 30 days. A user can have at most 10 active device tokens.
Changing the password, suspending the account, or using logout-all invalidates
all existing app tokens through `session_version`.

Use `POST /auth/logout` to revoke the current device token and `GET /me` to
validate a stored token.

## Profile And Sessions

- `POST /profile` with `{"username":"new_name"}` updates the profile.
- `POST /profile/password` changes the password and invalidates every browser
  session and app token.
- `POST /profile/logout-all` with the current password invalidates all sessions.

## Initial Sync

`GET /bootstrap` returns one startup snapshot:

- `user`: current account profile
- `catalog`: up to 100 newest songs
- `library.favorite_song_ids`
- `library.playlists`, including ordered `song_ids`
- `library.history`, limited to 30 recent listens
- `server_time`: cursor foundation for a future delta-sync endpoint

Use `GET /songs?page=1&limit=50&q=&mood=` for paginated catalog browsing and
`GET /library` to refresh only user-owned state.

## Idempotent Mutations

```http
POST /favorites/sync
{"song_id":42,"favorite":true}

POST /playlists
{"name":"Late Night"}

POST /playlists/song
{"playlist_id":7,"song_id":42,"present":true}
```

Playlist management also supports `/playlists/rename`, `/playlists/delete`,
`/playlists/reorder`, and `/playlists/visibility`. All are `POST` endpoints and
verify playlist ownership from the Bearer token.

Use `GET /history?page=1&limit=30` for paginated listening history and
`POST /history/clear` to remove it.

Clients send the desired final state, so retrying after a timeout does not
duplicate favorites or playlist songs.

## Listening Flow

1. `POST /listens/start` with `{"song_id":42}`.
2. Play the song for at least the returned `threshold_seconds`.
3. `POST /listens/complete` with the same song ID and returned ticket.

Completing too early returns `425 listen_threshold_pending`. Tickets are stored
as hashes, expire after two hours, and can only be consumed once.

## Production Migration

Import `migrations/20260719_api_v1.sql` before enabling app clients when
`AUTO_MIGRATE=false`. Never place the raw Bearer token in logs, URLs, analytics,
or crash reports.
