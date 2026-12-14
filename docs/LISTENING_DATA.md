# Listening data in Vibebox 2.4

## 2.4.1 foundation (opt-in migration)

Qualified listens remain on the existing ticket flow. The 60-second duplicate
guard applies to the same account and song. Browser Repeat One still shares its
qualified ticket; the new playback-session ID changes each time playback repeats.
Gapless promotes the standby element; crossfade can track two progressing decks.
Playback telemetry never alters volume, EQ, playback rate or VibeMotion.

Run `migrations/20261213_listening_foundation.sql` explicitly only after approval.
The app probes for all four tables and remains usable on the legacy schema.
`migrations/rollback/20261213_listening_foundation.sql` removes only the new data
and indexes; it restores a foreign-key supporting index first because InnoDB
may drop the prior implicit one. Take a backup and check free space and DDL
locking on a copy. This is MySQL 8+/MariaDB 10.2+ SQL (CTE for rankings); tested
on local MariaDB. Shared-hosting limits and any production plans are untested.

- Preferences store account flags, a revision that invalidates pending batches
  and a pruning timestamp. Existing qualified history defaults on; session and
  resume collection separately default off.
- Sessions store account/track, random 128-bit playback identity, UTC ms first
  and last accepted sample, last sequence and interval end, deck duration,
  content advanced, optional validated position, source and final outcome.
  Resume-only ingestion keeps a short-lived sequencing row with zero measured
  duration, not a playback interval.
- Interval rows store only measured start/end and deck identity. Adjacent
  segments coalesce; reports clip to the date range and merge overlapping
  intervals across tabs/decks for account wall time. Deck time sums overlaps;
  content time advances at playback rate (2x can play twice the content).
  Time is measured progress, including mute/volume zero and any successful
  automated transitions, not proof that a person heard audio.
- Completion and skip rates share the denominator of sessions that started in
  the selected window, have measured playback, and ended with a recognized
  completion or manual skip. Unknown outcomes are excluded. Source counts
  cover measured sessions starting in the period. No old time is backfilled.
- Resume is opt-in, scoped to account/track, starts only after a user action,
  ignores changed duration and clears near-end/completed records. History
  clear also removes session intervals, saved positions and pending grants.
- Collection uses at most 20 events per batch, a 40-event in-memory cap,
  15-second cadence plus transitions, and three retry attempts. Server checks
  auth/CSRF, consent revision, issued clock, payload, sequence, track and rate
  bounds. It cannot cryptographically prove what a browser played. A sudden
  exit, suspended/background timer, or failed keepalive can lose samples.

New data is visible for 90 days. Expired rows for active collectors are pruned
opportunistically, no worker required; dormant accounts can still hold expired
rows until renewed collection or manual deletion. On an opted-in account,
deleting history also removes these derived inputs. Disabling collection stops
new writes; explicit deletion removes retained rows. Nothing leaves Vibebox.

Budget roughly 0.2–0.4 KB per session plus about 0.1–0.2 KB per stored interval
including indexes (before page overhead, backups or redo logs): about 30–60 MB
per 100k sessions with one interval, scaling with pauses/seeks. The legacy
qualified history rows and new covering indexes are separate overhead.

Run `tests/playback-foundation-model.php` and `tests/listening-benchmark.php`
only on the seeded disposable `vb_player241_fixture` schema via
`QA_FIXTURE_DB_PORT` and `QA_FIXTURE_SCHEMA`.
`tests/playback-foundation-browser.cjs` also requires the isolated app URL,
test account credentials, Playwright, and `QA_WAV` (60 seconds).

## 2.4 baseline

The current release keeps the existing schema. Each accepted `listen_history`
row is one qualified listen. Its timestamp is the time of qualification, not
playback start. Browser tracking starts when media is playing and counts
wall-clock time toward a threshold (half the stored track duration, capped at
30 seconds, or 30 seconds if unknown). The browser ticket also checks elapsed
server time. The API checks elapsed time with its own single-use ticket; it
cannot independently verify playback. The service suppresses the same
account/track pair within 60 seconds. Repeat-one is part of the same browser
playback attempt; crossfade and gapless qualify the next deck only after
promotion. The media engine and tracking implementation are unchanged.

History belongs to the signed-in account. Deleting a track currently deletes
its history rows, so older counts can shrink. If legacy history contains an
orphaned row, the timeline shows it without playback actions. Rankings use
current catalog metadata; “first heard” means first in retained history.
Deleting history does not rewrite the catalog's historic global play counter.

History date filters are inclusive local dates. The server converts those
boundaries to instants and uses the browser's IANA zone (UTC fallback).
The recorded MySQL DATETIME is interpreted in the database session time zone.
If the host changed its time zone since old rows were written, those rows
cannot be corrected from existing records alone. The All time chart shows up
to 90 recent months; counts and rankings still cover the full interval.

## Proposed follow-up (not applied)

After inspecting existing indexes on a database copy, consider a composite
`listen_history (user_id, listened_at, id)` index for History and period scans,
plus `(user_id, song_id, listened_at)` if needed by the existing write guard.
Test query plans and write cost before approving. Rollback: drop only the new
named indexes; confirm the original foreign-key indexes are still present.

To measure listening time, collect new **active playback intervals**, not full
track durations. A proposed separate table has an account ID (FK), a random
playback-session ID, monotonically increasing segment sequence, UTC start/end
instants, logical track ID and optional validated resume position. Enforce a
unique key on account/session/sequence; authenticate and rate-limit ingestion,
cap client claims against server elapsed time, exclude pause/seek/buffering/
preload, and bound retries. Compute total listening time as the union of
active intervals for the account, including across tabs and overlapping decks.
Define retention and per-account deletion before rollout. Never backfill from
existing history. Rollback: disable ingestion and reads, retain or delete the
new table only under an approved retention plan; existing history is unchanged.

## Repeatable checks

`php tests/listening-insights-model.php` runs calendar checks without a
database. Giving it `QA_FIXTURE_DB_PORT` also exercises DST and a 100,000-row
profile in the disposable `vb_player24_fixture` schema.

`tests/listening-insights-fixture.sql` extends the isolated Chromium fixtures
(four test users with IDs 1–4, four fixture songs with IDs 1–4, the existing
`Audit Playlist` for user 1, fixture MP3/WAV served locally, and empty listening
history). Load this extension only in that disposable schema. Then run
`node tests/listening-insights-browser.cjs` with the same `QA_URL`,
`QA_PASSWORD`, `QA_CHROME`, and `QA_PLAYWRIGHT` setup as the existing browser
tests. Run existing regression separately from this seed.
