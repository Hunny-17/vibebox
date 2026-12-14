# Smart Library 2.5

The catalog is shared. Favorites, qualified listening history and playlist
definitions belong to an account. Bulk removal unfavorites selected tracks;
it never deletes catalog rows or audio. Regular playlists store tracks; smart
playlists store only rules.

| Collection | Condition |
|---|---|
| On Repeat | At least two qualified listens within 30 days. |
| Top Tracks | At least one qualified listen, sorted by retained listen count. |
| Rediscover | Last qualified listen more than 30 days ago. |
| Recently Added | Shared catalog entries added within 30 days, from songs.created_at. |
| Favorite Artists | Nonblank artist from a track in this account's favorites. |
| Never Played | No qualified listen in retained history. Clearing history changes the result. |
| Deep Cuts | Album tracks with at most five global catalog plays and no qualified listen in this account's retained history. |
| Continue Listening | Valid, opted-in resume position updated within 90 days. |

Version 1 JSON contains `version`, `match` (all/any), `sort`, `limit` and
`rules` (one to eight entries with `field`, `op`, `value`). Text matching is
literal. Favorite takes a Boolean; date rules use 1971–2099 in database time
at midnight; counts and duration take bounded whole numbers. Completion and
skip thresholds use 0–100% and count measured sessions with a recognized
completion or skip outcome. Measured duration uses **deck seconds** from
sessions updated within retention, not union time across tabs. Missing
measurements/denominators remain NULL. Preview sends rules in a POST body.

Results are evaluated live, not cached or materialized. List and preview
return 24 rows plus a lookahead, with up to 500 catalog pages. Playback and
bulk queue snapshots are capped at 200 tracks; background rule updates cannot
change a running context. Appending to queue keeps existing entry IDs and
generates a new ID for each added entry, including repeated tracks.

`migrations/20261213_smart_library.sql` optionally creates an owner-indexed
table for up to 50 definitions per account. Apply only after approval and
backup. The rollback in `migrations/rollback/20261213_smart_library.sql`
removes definitions only. Without 2.5, browse and preview still work.
Measured rules and Continue Listening require 2.4.1 and the corresponding
permissions. Tested on MariaDB 10.4.32, not shared hosting.

The existing opportunistic 90-day Foundation pruner deletes at most 100
expired sessions and 100 resume records per account per pass. A full batch
can retry after five minutes of activity; otherwise it checks daily. Expired
data is excluded from smart results even before physical removal. Dormant
accounts are not automatically pruned; explicit deletion still works.

The `smart-library-*` tests and fixtures target a disposable database only.
Run browser tests with `QA_SMART_SAVED=1` and `QA_SMART_FOUNDATION=1` when those
migrations and their opted-in fixtures are present.
