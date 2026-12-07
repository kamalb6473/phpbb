# Native Community Suite — Invision Community Parity Roadmap

Benchmark reviewed: Invision Community 5 / 5.1 public feature descriptions, as of 2026-12-07.

This roadmap is for native phpBB implementation. Prefer phpBB services, ACLs, migrations, events, templates, language packs, and existing database conventions over a parallel framework.

## Status key

- [x] Implemented in the current feature branch (confirmed by reviewed commits or the project hand-off notes).
- [ ] Audit required: inspect the current branch before deciding whether implementation is missing or incomplete.
- [ ] Planned: not yet confirmed as implemented.
- [ ] Defer: useful parity, but not a near-term dependency.

## Feature inventory

### 1. Content engagement and reputation
- [x] Post reactions (native implementation; custom reaction administration still needs an audit).
- [x] Positive and negative reputation awards on approved posts, optional reason, recipient derived from post, ACL gate, and one award per member/post (per project hand-off).
- [ ] Audit reaction types, reaction summaries, reaction removal/change rules, and ACP configuration.
- [ ] Add reputation history/ledger views to member profiles.
- [ ] Add reputation totals and contributor leaderboard.
- [ ] Define anti-abuse limits, eligibility rules, and staff weighting; do not let reputation be farmed through repeated low-value actions.

### 2. Achievements, points, badges, and ranks
- [ ] Build ACP achievement definition workflow (create, edit, enable/disable, delete safely).
- [ ] Define achievement rule types and event triggers.
- [ ] Add points ledger and configurable points awarded by rules.
- [ ] Add manually awardable badges and automatic badge rules.
- [ ] Add rank definitions, thresholds, and automatic rank progression.
- [ ] Add member achievement/badge display and achievement history.
- [ ] Add leaderboard views (all-time and period-based).
- [ ] Add per-rule and per-period earning caps, duplicate-event protection, and auditable manual adjustments.
- [ ] Add permission checks and ACP descriptions for every management action.

### 3. Profiles and member discovery
- [ ] Audit native profile fields, avatar/cover support, profile activity, and profile tabs.
- [ ] Add member following and follower lists.
- [ ] Add member directory filters and sorting.
- [ ] Add ignore/mute controls with predictable handling of ignored content.
- [ ] Audit profile privacy and field visibility permissions.

### 4. Activity streams and content discovery
- [ ] Add an all-activity stream spanning supported content events.
- [ ] Add unread-content and followed-content streams.
- [ ] Add saved/custom member streams with filters (content type, author, forum, tag, date).
- [ ] Add content tags, tag following, and tag permissions/moderation.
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
- [ ] Design clubs as permissioned member-created spaces, not as a fork of the forum system.
- [ ] Support club ownership, moderators, membership approval, visibility, and invitations.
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

1. **Achievements foundation:** rule/achievement data model, points ledger, event-trigger service, duplicate protection, and ACP CRUD.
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

## Benchmark references

- Invision Community platform features: https://invisioncommunity.com/platform-features/
- Invision Community forums: https://invisioncommunity.com/__old/features/forums/
- Invision Community content engagement: https://invisioncommunity.com/__old/features/content-engagement/
- Invision Community gamification: https://invisioncommunity.com/__old/innovate/gamify/
- Invision Community 5.1 achievements and tagging updates: https://invisioncommunity.com/news/
