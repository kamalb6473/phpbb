# Native Community Suite — Feature Roadmap

This roadmap is for native phpBB implementation. Prefer phpBB services, ACLs, migrations, events, templates, language packs, and existing database conventions over a parallel framework.

## Status key

- [x] Implemented in the current feature branch.
- [ ] Audit required: inspect the current branch before deciding whether implementation is missing or incomplete.
- [ ] Planned: not yet confirmed as implemented.
- [ ] Defer: useful capability, but not a near-term dependency.

## Feature inventory

### 1. Content engagement and reputation
- [x] Post reactions (native implementation; custom reaction administration still needs an audit).
- [x] Positive and negative reputation awards on approved posts, optional reason, recipient derived from post, ACL gate, and one award per member/post (per project hand-off).
- [ ] Audit reaction types, reaction summaries, reaction removal/change rules, and ACP configuration.
- [ ] Integrate existing reputation history, score, and leaderboard service methods into member-facing profile/leaderboard pages.
- [ ] Define anti-abuse limits, eligibility rules, and staff weighting; do not let reputation be farmed through repeated low-value actions.

### 2. Achievements, points, badges, and ranks
- [x] Add the initial achievement service for defining achievements, manually awarding enabled achievements, and reading a member's awards.
- [x] Add the ACP achievement definition/award workflow (list, create, edit, enable/disable, safe deletion of unused definitions, manual member awards).
- [x] Add automatic post-count milestone awards for enabled `first_post`, `posts_10`, and `posts_100` definitions via `core.submit_post_end`; only newly submitted approved posts that count toward member post totals qualify. These definitions are created by an administrator in ACP using the matching language keys.
- [ ] Add an immutable points ledger and configurable points awarded by rules (the current definition's points field is not yet a complete points/rules engine).
- [x] Add a post-count automatic badge rule listener; reaction and other activity-based automatic rules remain planned.
- [ ] Add rank definitions, thresholds, and automatic rank progression.
- [x] Display earned achievements on member profiles with localized title/description fallback, icon label, points, and earned date. (Profile history view; no separate all-definitions catalogue yet.) Existing earned badges remain queryable when a definition is disabled; disabling only prevents new awards.
- [ ] Add leaderboard views (all-time and period-based).
- [ ] Add per-rule and per-period earning caps, duplicate-event protection, and auditable manual adjustments.
- [ ] Add permission checks and ACP descriptions for every management action.

### 3. Profiles and member discovery
- [ ] Audit native profile fields, avatar/cover support, profile activity, and profile tabs.
- [x] Add the persistent one-way member-follow service, ACL permission, migration, follower/following lookups, and profile visibility checks at service level.\n- [ ] Build follow/unfollow controls, profile follower/following pages, notification integration, and private-profile follow requests.
- [ ] Add member directory filters and sorting.
- [ ] Add ignore/mute controls with predictable handling of ignored content.
- [ ] Audit profile privacy and field visibility permissions.

### 4. Activity streams and content discovery
- [x] Add the initial privacy-filtered activity event store and feed service.
- [ ] Build the all-activity stream UI and connect supported content events to it.
- [ ] Add unread-content and followed-content streams.
- [ ] Add saved/custom member streams with filters (content type, author, forum, tag, date).
- [ ] Audit the existing native tag service and add tag following, tag permissions, suggestions, and moderation.
- [ ] Add curated/featured content ("Our Picks") and hot-topic indicators.
- [ ] Audit advanced search filters and links to the first unread post.

### 5. Discussion and Q&A
- [ ] Audit topic/post tools, editor, quoting, attachments, drafts, and post highlighting.
- [ ] Add optional question-and-answer mode with helpful votes and accepted/best answer.
- [ ] Audit poll options, multiple choice, vote changes, closing dates, result visibility, and anti-double-submit protections.
- [ ] Add topic follow controls and notification preferences.
- [ ] Consider moderator topic assignment and response/workload tracking.

### 6. Messaging and notifications
- [ ] Audit phpBB private-message functionality against multi-member conversations and inbox organization.
- [ ] Add granular notification preferences for follows, mentions, quotes, reactions, reputation, and achievements.
- [ ] Audit email digests and notification delivery reliability.
- [ ] Consider real-time notification updates after core functionality is stable.

### 7. Groups, clubs, and member spaces
- [x] Add the community-group service for creation, join policies, membership, approval, visibility-aware lookup, and member lists.
- [x] Build the group directory, dedicated group pages, create/join/leave controls, and pending-request management.
- [x] Support club ownership and moderator roles, including approval, role changes, and member removal.
- [ ] Add invitation workflows and permissioned club content spaces.
- [ ] Add club forums first; evaluate galleries, calendars, and downloads as separate later modules.
- [ ] Integrate club permissions with phpBB ACL and group membership.

### 8. Moderation, safety, and administration
- [ ] Audit reports, approval queues, soft-deleted content, warnings, and moderator logs.
- [ ] Add moderation actions and member sanctions with clear audit trails.
- [ ] Add topic assignment and escalation workflow.
- [ ] Ensure all new ACP modules have granular ACLs, language descriptions, CSRF protection, and safe deletion behavior.

### 9. Analytics and platform polish
- [ ] Add basic community engagement metrics and leaderboards.
- [ ] Audit mobile usability, accessible controls, theme compatibility, and dark-theme behavior.
- [ ] Add caching and query/index review for high-volume streams and leaderboards.
- [ ] Add automated unit/functional tests and migration upgrade/downgrade coverage for each feature.

## Recommended delivery order

1. **Achievements foundation (in progress):** ACP definition CRUD and manual awards are implemented. Next add member-facing presentation, automated rules, a points ledger, and rank progression.
2. **Member-facing gamification:** badge/rank display, achievement history, manual awards, and leaderboard.
3. **Reputation polish:** history, totals, leaderboard, anti-abuse limits, and comprehensive tests.
4. **Profiles and discovery:** follows, directory improvements, ignore controls, and profile activity.
5. **Activity streams and tagging.**
6. **Q&A and discussion enhancements.**
7. **Notification preferences and messaging improvements.**
8. **Clubs/community spaces.**
9. **Moderation and analytics expansion.**

## Engineering acceptance checklist

For every feature:
- Use native phpBB architecture and coding conventions.
- Add migrations with safe install/upgrade behavior.
- Enforce permissions and ownership on the server; never trust submitted user IDs.
- Protect state-changing requests with form tokens and validate all inputs.
- Prevent duplicate awards/votes/events at the database/service layer, not only in templates.
- Add language strings and ACP permission descriptions.
- Add unit/functional tests for allowed, denied, duplicate, invalid, and boundary cases.
- Run PHP lint, relevant PHPUnit/functional tests, and migration/runtime checks where an environment is available.
- Record exactly which checks were run; do not claim runtime verification when only static inspection was possible.

## Development update — achievement ACP

Implemented on `feature/native-community-suite`:
- ACP module registration behind `a_manage_achievements`.
- Definition listing, creation, editing, enable/disable, and safe deletion only when no awards exist.
- Manual awards to existing normal/founder members, with duplicate protection.
- Server-side manager permission checks and form-token validation.
- Admin log entries for create, edit, status changes, delete, and awards.
- Unit tests for the manager's non-admin access restrictions.
- Corrected the malformed SQL string in the original award lookup.
- Removed overlapping reaction/reputation table declarations from the advanced-poll migration so each foundation migration owns its own tables; the advanced-poll migration now depends on the shared reputation/achievement foundation.

Verification: source files and branch head were inspected through GitHub. PHP lint, PHPUnit, migration execution, and live ACP/database checks have not been run in this session.


## Development update — automatic post milestones

- Added a separate internal award method so automatic awards do not bypass or weaken the ACP-only manual award method.
- Registered an event subscriber on phpBB's `core.submit_post_end` hook, after the post transaction commits.
- Awards are considered only for newly submitted approved posts whose stored `post_postcount` flag is set. Edits, unapproved posts, soft-deleted posts, guests, and forums that do not count posts are excluded.
- Supported milestone definition IDs are `first_post`, `posts_10`, and `posts_100`. Administrators must create and enable these definitions in ACP. Suggested English language keys are `ACHIEVEMENT_FIRST_POST`, `ACHIEVEMENT_FIRST_POST_DESC`, `ACHIEVEMENT_POSTS_10`, `ACHIEVEMENT_POSTS_10_DESC`, `ACHIEVEMENT_POSTS_100`, and `ACHIEVEMENT_POSTS_100_DESC`.
- Duplicate checks use the existing user/achievement primary key as the database-level uniqueness constraint; repeated event delivery is ignored by the pre-insert lookup.

Verification: source and event contract were inspected. PHP lint, PHPUnit, database concurrency tests, and live event execution have not been run.


## Development update — full community platform scope

The target is a complete, connected community experience with integrated social features, content discovery, communication, moderation, and member progression. Delivery is staged so each capability is usable and permission-safe before the next is layered on:

1. Member follows: profile controls, follower/following pages, and board notifications are in place; next add private-profile requests.
2. Clubs: directory, dedicated pages, membership controls, and moderator roles are in place; next add invitations and dedicated content spaces.
3. Activity streams: connect posts, reactions, follows, club activity, and moderation-safe visibility to global, followed, and custom streams.
4. Messaging and notifications: improve conversation organization, multi-member conversations, follows/mentions/reactions/club notifications, and preferences.
5. Moderation: unified reports and queues, moderator actions, sanctions, audit logs, and clear escalation paths.
6. Gamification and discovery: complete points rules, badges, ranks, leaderboards, member directory, and content discovery.

Member follows and clubs added on the feature branch:
- Added one-way follow relationships, a composite primary key, follower/following indexes, and the `u_follow_members` ACL.
- Added profile follow/unfollow controls, follower/following counts and lists, and a notification type delivered through phpBB's notification manager.
- Added a notification-type migration and registered the notification service and language labels.
- Added a community group directory and dedicated group pages with create, join, leave, pending approval, and active member lists.
- Added owner/moderator role controls, member removal, and server-side checks for moderator actions and group visibility.
- Private-profile follow requests, invitations, and dedicated club content spaces remain planned.

Verification: source files and branch contents were reviewed through GitHub. PHP lint, PHPUnit, migration execution, and live profile, notification, and club workflows have not been run in this session.


## Development update — member profiles, notifications, and clubs

- Profile follow actions use POST requests protected by phpBB form tokens; successful new follows create board notifications for the followed member.
- Member profiles link to dedicated follower and following lists. List queries filter out non-member account types and retain the profile visibility check.
- The community page is exposed in the quick-links navigation and supports group discovery, creation, visibility and join-policy display, membership requests, leaving, and moderator tools.
- Club moderation is enforced by the service layer: active owners and moderators can review requests and remove eligible members; only owners and administrators can assign or revoke moderator roles. Owners cannot be removed or leave without transferring ownership.
- Invitations, private-profile follow requests, club-specific forums/content, and deeper ACL integration are still outstanding.

Verification: static source review only. No PHP lint, automated tests, migration run, or live browser/database test was performed.


## 10. Identity, social login, and SSO integrations — expanded gap

The branch inherits phpBB OAuth infrastructure, including Google, Facebook, and Twitter service implementations and UCP OAuth account-linking flows. Social login is therefore not wholly absent. The gaps are provider modernization, broader protocol coverage, complete administration, and security/lifecycle tests.

- [ ] Audit registration/login and UCP account linking for every bundled provider: unlinking, duplicate identity handling, recovery, changed email, disabled provider accounts, and provider outages.
- [ ] Verify Google OAuth/OIDC configuration and scopes; add Apple, Microsoft Entra ID, GitHub, and Discord providers where appropriate and supported by maintained libraries.
- [ ] Add a generic OpenID Connect provider with issuer discovery, authorization-code flow, PKCE, nonce/state validation, JWKS rotation, strict redirect URI validation, and verified-email policy.
- [ ] Add SAML 2.0 service-provider integration for enterprise identity providers such as Entra ID, Okta, and Keycloak, with signed assertions, audience/recipient validation, replay protection, metadata rotation, and explicit account-linking policy.
- [ ] Add safe external identity linking for existing members. Never silently merge accounts solely on matching email unless verified-email assurance and local policy explicitly permit it.
- [ ] Add ACP controls for provider enablement, credentials, scopes, button ordering, domain restrictions, group mapping, and registration policy.
- [ ] Add optional SSO, logout/session policy, just-in-time provisioning, deprovisioning, and group/role synchronization.
- [ ] Add authentication audit events, rate limits, token secrecy, secure secret storage, and provider contract tests.

## 11. Attachments, object storage, and cloud integrations — expanded gap

phpBB already has a storage abstraction and provider/adapter collections. The inspected branch currently registers the local storage adapter/provider in its storage service configuration. This is a foundation, not evidence that S3 or other cloud backends are implemented.

- [ ] Audit attachments, avatars, backups, thumbnails, generated media, and suite downloads; identify every path bypassing the storage service.
- [ ] Implement an Amazon S3 adapter/provider using a maintained AWS SDK, with region, bucket, endpoint, credentials/role auth, path-style options, TLS, and least-privilege configuration.
- [ ] Add tested S3-compatible configurations for Cloudflare R2, MinIO, Backblaze B2, and Wasabi. Document provider-specific limitations rather than promising universal compatibility.
- [ ] Support stream upload/download, object metadata/existence, deletion, configurable private/public delivery, short-lived signed URLs, and optional CDN/custom-domain delivery.
- [ ] Design multipart uploads, retry/backoff, checksum validation, idempotent writes, timeout handling, and incomplete-upload cleanup.
- [ ] Add optional server-side encryption, bucket policy guidance, credential rotation, secret redaction, and storage health diagnostics.
- [ ] Build a resumable local-to-cloud migration tool with dry-run, checksum/file-count verification, retry, failure reports, and safe cutover/rollback.
- [ ] Preserve attachment ACL checks before redirects or signed URLs; private files must never become public due to bucket/CDN misconfiguration.
- [ ] Add quotas, per-group limits, retention/orphan cleanup, observability, backup, and restore procedures.
- [ ] Add adapter contract and integration tests for large files, interrupted uploads, missing objects, permission denial, and provider outages.

## 12. Public publishing and blog completeness — clarified status

The current blog manager supports owner-controlled drafts/publishing and public, members-only, and private visibility values. This is a service/data foundation, not a complete public blogging product.

- [ ] Add public blog index and individual entry routes with profile/blog navigation, pagination, category/tag filtering, and canonical URLs.
- [ ] Add member-facing create/edit/delete/publish/unpublish workflows, preview, draft management, and safe rich-content rendering through phpBB's formatter.
- [ ] Enforce guest/member/owner visibility consistently in list, detail, search, activity feed, and API queries.
- [ ] Add comment moderation, reporting, approval controls, edit/delete policy, rate limits, and notifications.
- [ ] Add blog profile settings, author biography/cover, categories, tags, featured entries, RSS/Atom, sitemap/structured data, SEO metadata, and social-sharing metadata.
- [ ] Add group/club blogs after club-level ACLs and content ownership are established.
- [ ] Test guest/member/owner/moderator access, unpublished/private entries, direct URL access, and search/feed leakage.

## 13. Updated delivery order for the next implementation cycles

1. **Close current vertical slices:** finish public blogs, downloads, calendar/events, polls, and club workflows end-to-end (routes/controllers, forms, CSRF, ACL, templates, language, ACP/UCP, notifications, tests).
2. **Storage integration:** implement S3 adapter/provider and adapter contract tests, then cloud migration and operational controls. This unlocks reliable gallery, downloads, and larger media workloads.
3. **Authentication and identity:** audit existing OAuth account linking first; then implement modern OIDC provider support and Apple/Microsoft/GitHub/Discord adapters, followed by optional SAML and enterprise provisioning.
4. **Publishing and discovery:** finish CMS blocks/page builder, articles/knowledge base, unified feeds, trending, and digest delivery.
5. **Trust and operations:** unified moderation queues, warnings/appeals, topic assignments, audit, and analytics.
6. **New verticals:** courses, quests, live topics/webinars, memberships, and digital commerce.
7. **Polish and extensibility:** theme editor, REST API/webhooks, import/export, accessibility, performance, and multi-community operations.

### Branch inspection — 2026-12-07

Inspected branch head `41802a7579dd386d6c5c922b3b9cf34a52601ae2`.

- Existing OAuth services include Google, Facebook, and Twitter; UCP OAuth account-linking infrastructure is present. Provider modernization and complete identity lifecycle tests remain open.
- Existing storage abstraction exposes adapters/providers and local storage; the inspected service registration wires the local adapter/provider. No S3/R2/MinIO adapter was found in the inspected storage service configuration or adapter paths.
- Blog manager supports draft/published states and public/member/private visibility at service level. Public blog routes, index/profile UI, feeds, SEO, and end-to-end tests remain open.
- No PHP lint, PHPUnit, migration execution, browser workflow, or cloud-provider integration test was run during this roadmap audit.

## Implementation progress — public blog read path

The native blog slice now includes a dedicated upgrade-safe migration for `blog_entries` and `blog_comments`, the `u_blog` permission (granted to standard/full member roles), visibility-filtered and paginated entry retrieval, author metadata in entry queries, and public `blog.php` index/detail pages with a prosilver template and English language strings. The install-schema test now asserts both blog tables. The authoring workflow, comment listing/moderation, RSS/Atom feeds, SEO metadata, and additional styles remain outstanding. No PHP lint, database migration run, or automated test execution has been performed yet; treat this slice as committed but not test-verified.


## Development update — member blog authoring

- Added an authenticated authoring route for members with the `u_blog` permission.
- Added create/edit forms for titles and plain-text entry bodies, with public, members-only, and private visibility choices.
- Added separate save-as-draft and publish actions, using phpBB form-key validation.
- Editing is restricted to the entry owner in both the controller and the blog manager; the service remains responsible for content validation and ownership checks.
- Added author controls on the blog index and owner-only edit links on entry pages, plus English language strings.

Remaining blog work: comment display/submission and moderation, RSS/Atom feeds, canonical/SEO metadata, richer content formatting, and broader tests. The current editor intentionally stores escaped plain text rather than accepting arbitrary HTML.

Verification: reviewed the committed controller, template, language file, and migration source. PHP lint, PHPUnit, browser submission, and database migration execution have not been run in this session.


## Development update — blog comments and moderation

- Added a visibility-aware comment query: readers see visible comments, while the entry owner can also inspect hidden comments.
- Added authenticated comment submission with server-side permission, entry-visibility, and body-length checks.
- Added owner-only hide/restore moderation for comments on their own entries. Moderation updates are constrained by both comment ID and entry ID.
- Added comment rendering, author/date metadata, a submission form, owner moderation controls, and English language strings.
- Reused phpBB form-key validation for comment submissions and moderation requests; successful actions redirect back to the entry to avoid resubmission.

Remaining blog work: RSS/Atom feeds, canonical/SEO metadata, richer content formatting, attachments, rate limiting/spam controls, and dedicated tests for visibility and moderation edge cases.

Verification: reviewed source changes and corrected exception namespace escaping. PHP lint, PHPUnit, browser submissions, and database migration execution have not been run in this session.


## Development update — public blog syndication

- Added RSS 2.0 and Atom feed endpoints at `blog_feed.php?format=rss` and `blog_feed.php?format=atom`.
- Added a dedicated public-only query for feeds. It selects only published entries with public visibility, regardless of the current viewer's login state; member-only entries, drafts, and private entries are excluded.
- Added feed discovery links to the blog index and localized labels/descriptions.
- Feed output escapes XML content and includes entry titles, authors, update/publication dates, and canonical entry links.

Remaining blog work: canonical metadata on HTML pages, rate limiting/spam controls, richer content formatting, attachment support, and dedicated tests for visibility, comments, and feed output.

Verification: inspected the feed query and generated XML source. PHP lint, XML parser validation, PHPUnit, live feed requests, and database migration execution have not been run in this session.
