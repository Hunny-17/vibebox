# VibeIntelligence 3.0

Home keeps shared catalog shelves and lazy-loads at most three personal mixes.
Discovery means absence from retained qualified history, not never heard.
Daily Mix requires at least three related tracks for the strongest genre or,
when genre is missing from the profile, artist. Made For You uses other
related tracks. A track is not repeated across generated shelves. Rediscover
and Favorite Artists remain available as existing Smart Collections; long-idle
and favorite-artist candidates also feed the ranker. Continue Listening is
shown only with valid, opted-in Listening Foundation positions.

Candidate generation unions bounded artist, genre, album, favorite, long-idle,
new, and popular lanes plus a deterministic daily catalog window. Playlist
affinity contributes weakly through artist/genre/album, not access to someone
else's playlists. Candidate IDs are deduplicated before ranking, and missing
local files, unsupported formats, excluded recent tracks and hidden tracks
are not returned. No `ORDER BY RAND()` is used.

Artist 0.30, genre 0.19, album 0.08, favorite-artist 0.10, familiar 0.08,
novel/disused 0.09, catalog recency 0.07 and popularity 0.09 are hand-set
weights, not trained or optimal. Contribution values are normalized, with
popularity logarithmic and capped at 500. Affinity uses up to 5,000 qualified
events from the last year, 100 favorites, 80 playlist tracks and 60 positive
feedback signals. Qualified listens use log count with a 60-day decay; affinity
is divided by its per-dimension maximum. General picks use only recency and
popularity, plus catalog diversity. Unknown metadata has no contribution;
measured completion, skips and durations are intentionally not consumed.
Feedback contributes +/-0.18, and seeded Radio adds explicit similarity.
The reranker penalizes consecutive artists/albums, repeated artists/albums,
and an imbalance of familiar and retained-history-new tracks. Stable ID ties
and a UTC daily cycle avoid reshuffling on reload while inputs stay unchanged.
In sparse catalogs diversity is best-effort, and unrelated fallback tracks
never receive a personal explanation.

No durable profile or recommendation result cache is stored. Every requested
mix reads current, account-scoped inputs. This avoids reusing deleted data or
stale consent without background invalidation. Benchmarks distinguish first
request from warmed SQL buffers; there is no application-cache hit rate.
Already-started playback/queue snapshots aren't recalled when data changes.

Song and Artist Radio use a bounded snapshot. Autoplay is account-scoped
locally, off by default, and tries once when a context ends, for up to ten
consecutive automatic recommendations. It excludes recent IDs, respects
Repeat, Queue and Sleep, and cancels in-flight work on pause, clear or logout.
The existing Radio toggle retains its action, but uses the bounded engine.

Optional migration `migrations/20261213_vibeintelligence.sql` adds per-account
preferences and track feedback, separately from 2.4.1 and 2.5. Without it,
personalization can be turned off for the current sign-in, but feedback is
unavailable. Reset deletes feedback/hides, not History or Favorites.
Rollback removes only the new tables. No deployment or shared-hosting test.

Model, benchmark, and browser fixtures live in `tests/vibe-*`. The holdout
uses one synthetic future listen and excludes future history/catalog events
at the evaluation cutoff. It checks behavior and does not measure satisfaction
or validate the heuristic weights for real listeners.
