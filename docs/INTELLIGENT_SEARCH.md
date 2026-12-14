# Vibebox 3.3: Search checkpoint

Open `/search` as a signed-in listener. Existing Songs search remains available. The Search page follows the supplied HTML's title, search-led layout, tabs and filter pattern without embedding sample artwork, invented moods or sample history.

- Metadata ranks as exact, accent-folded exact, prefix, token and bounded fuzzy. Genre, artist and album filters preserve stored identity. Without `intl`, Vietnamese accents and combining marks still fold, but exact NFC comparison for other scripts depends on `intl`.
- Candidate SQL uses prepared statements, explicit `utf8mb4_unicode_ci`, literal wildcard escaping and deterministic ordering. Accent-insensitive expressions can scan. Pools are capped at 120 per category or 480 tracks for audio filters; counts and recall are bounded. Audio-only search is not an exhaustive catalog index.
- Audio filters require current, matching 3.2 quality and feature records. Spot BPM compares rounded BPM; ranges use the stored estimate. No FFmpeg runs in a request.
- Search queries owned and public playlists, and Smart Playlists when the optional table exists. History stays on the device, scoped to the account, with 30-day expiration and a 12-entry cap. Search neither uses history as a recommendation signal nor filters out recommendation hides.
- Play and Shuffle reuse the displayed page as a player snapshot. Search adds no player engine, service worker cache or periodic audio requests.

Run `php tests/music-search-unit.php` for parser/normalization checks. Screenshots in `vibebox-33-search-previews` use only synthetic fixtures. The approved Bright Signature screenshot was unavailable. Icon Studio, signature motion, site-wide visual rollout and full release regression remain open.

Phase 2 adds `tests/search-phase2-browser.cjs` for a disposable loopback fixture with analyzed click tracks, two accounts, private playlists and a paged synthetic catalog. It verifies Vietnamese exact/normalized/typo results, the distinct spot/range BPM semantics, stable pagination and account-scoped history expiration. Long fuzzy queries now prioritize candidates with the same suffix inside the bounded SQL pool before edit-distance scoring.

The shared Clean Light and Soft Dark tokens cover the desktop shell, Search and shared feature surfaces. `design-refinement.css` styles focus, selected tabs and the existing Now Playing audio panel; it introduces no JavaScript or animation. Phase 2 fixture previews are in `vibebox-33-phase2-previews`. For the proposed palette, white glyph contrast is 1.57:1 for Hidden Gems, 1.74:1 for Discovery, 1.96:1 for Smart Library and 2.23:1 for Top Tracks. Preserve the approved colors; use separately labeled controls rather than making those glyphs the sole functional affordance. The approved PNG and SVG HTML are still required for visual acceptance.
