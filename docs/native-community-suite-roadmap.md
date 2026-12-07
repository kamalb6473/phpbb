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
