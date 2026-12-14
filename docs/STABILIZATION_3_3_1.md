# Vibebox 3.3.1 stabilization

## Navigation

Soft navigation keeps the player outside the replaced layout. If the server renders a document for a different account (including a guest), the client now navigates to the new document instead of combining its layout with old player state. This check is a client state boundary, not a replacement for server authorization. The check also applies when a soft form returns an HTML page. Same-account navigation still keeps the original player.

`tests/professional-stability-browser.cjs` is intended for a disposable localhost fixture rooted at `/` or `/vibebox/`, with the 3.2 synthetic catalog and its two QA accounts. It exercises protected redirects, assets, player disposal, session changes across tabs, Back/Forward, reload and catalog deep links. The PHP built-in server does not validate Apache/FastCGI rewrite configuration or deployment TLS; perform those checks on the approved hosting environment when available.

## Migration approval checklist

The current release requires none of the three optional migrations for legacy catalog access. Validate server versions, engine, table collations, indexes, disk quota and DDL permissions on a restored copy first. On MariaDB 10.4, applying Listening Foundation, then Smart Library, then VibeIntelligence and rolling back in reverse preserved base songs and qualified history. The latter two migrations do not require Foundation; using one order makes a release easier to validate and reverse.

- Back up catalog, account, qualified history and existing settings; verify restore on an isolated database. Plan for DDL locking and free disk for index creation plus backup/redo overhead. MySQL/MariaDB DDL can commit implicitly; do not assume a transaction makes the three scripts atomic.
- Rollback removes the optional stored data for the selected features: measured sessions/resume, saved Smart Playlist definitions or recommendation settings/feedback. Foundation rollback restores a supporting history index before removing its covering indexes. Do not blindly rerun a partially completed migration or rollback.
- Foundation's existing sizing estimate is about 30–60 MB per 100,000 measured sessions with one interval, excluding the old history and new indexes, backups and redo. Real interval count, saved Smart Playlist definitions and feedback volume determine actual growth. Review the existing opt-in and pruning policies in `LISTENING_DATA.md` before enabling collection.

## Audio batch approval checklist

Use the existing CLI with an explicit approved directory, private manifest path and bounded limit. Keep the quality manifest and adjacent feature shards together, back up first and keep them outside public serving. Pass the reported `continueAfter` back as `--after`; do not retry a corrupt manifest by deleting it without a backup. A failed decode and an inconclusive signal are different outcomes. The web process uses metadata/version freshness checks; the offline CLI checks the content hash. Re-analyze after media replacement, especially when size and modification time are preserved.

The fixture exercised 17 WAV resources, cursor continuation, measurements for LUFS/true peak/loudness range and BPM/key, and the existing stale/corruption checks. Its roughly 12 KB manifests are a fixture observation, not an estimate of the actual library. Long or dense tracks and the number of retained shard entries affect CPU, storage and temporary-file needs. Do not scan the live library without approval.
