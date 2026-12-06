# Native Community Suite

This document defines the core implementation boundary for the community features requested for phpBB 4.0. It is an implementation contract, not a claim that the features are already implemented.

## Non-negotiable architecture

- Implement in phpBB core under `phpbb\\`, not under `ext/`; no extension dependency or extension enablement step.
- Use Symfony services/controllers and phpBB's routing, ACL, notification, storage, search, user, group, and migration infrastructure.
- Every persistent change is delivered through reversible, versioned phpBB database migrations. Do not edit installed schemas manually.
- All write endpoints require CSRF/form-key validation, explicit ACL checks, ownership checks, and input validation. Escape output through Twig.
- Reuse existing attachments/storage for media and downloads; reuse groups for membership identity; reuse poll infrastructure where possible; reuse notifications and search indexing rather than building parallel systems.
- Keep feature flags/configuration in ACP and preserve existing forum-only deployments by defaulting optional modules to disabled until configured.
- Add unit, functional, migration-upgrade, permission-matrix, and browser-level tests for each vertical slice.

## Feature map

| Requested capability | Core subsystem and integration |
| --- | --- |
| Member blogs | `phpbb\\blog`: blog entries, drafts, comments, per-user visibility, moderation, profile integration |
| Photo/media galleries | `phpbb\\gallery`: albums, media metadata, attachment/storage-backed originals and thumbnails, ACL |
| Download repository | `phpbb\\downloads`: categorized file records over existing storage, versioning, access rules, download audit |
| CMS/page builder/portal | `phpbb\\cms`: pages, revisions, blocks/widgets, menu placement, safe structured content; no executable template content |
| Event calendars | `phpbb\\calendar`: events, recurrence rules, RSVP, timezone-aware display, reminders |
| Social groups/clubs | Extend native groups with discoverability, join requests, owners, group content and activity |
| Topic/post tags | `phpbb\\tag`: normalized tags and topic/post relations, moderation and search integration |
| Reactions/upvotes | `phpbb\\reaction`: configurable reaction types, unique user-target constraint, aggregate counters |
| Reputation | `phpbb\\reputation`: auditable ledger, configurable sources/limits, anti-abuse controls |
| Badges/achievements | `phpbb\\achievement`: definitions, criteria evaluator, awards, member display |
| Paid memberships | `phpbb\\membership`: plans, entitlements, billing-provider abstraction, webhook verification and renewal state |
| Digital store | `phpbb\\commerce`: products, orders, entitlements, receipts, provider-backed payment; never store card data |
| Visual editor | Extend native posting/editor pipeline with a secure structured editor; retain BBCode/text formatter compatibility and server-side sanitization |
| Activity stream | `phpbb\\activity`: privacy-aware event feed sourced from domain events and existing notification/search systems |
| Profile walls | Extend profile with visitor messages, privacy controls, moderation and notification support |
| Inline moderation | Extend topic list bulk-action controller/forms with ACL-filtered checkboxes and safe bulk operations |
| Banner/ad slots | `phpbb\\advertising`: placements, scheduling, targeting constraints, impression/click accounting and ACP controls |
| Automated promotions | `phpbb\\promotion`: rule definitions, scheduled evaluator, safe group/rank transitions, audit log |
| Dark mode/style switcher | Extend style preference selection with user preference, accessible toggle and theme tokens |
| Advanced polls | Extend poll model/UI for multiple questions, public/hidden voter policy, closing time and expiry behavior |

## Delivery sequence

1. **Shared foundations:** domain-event conventions, permission naming, moderation/audit patterns, migration conventions, upload/storage policy, ACP configuration patterns, and test fixtures.
2. **Community engagement:** reactions, tags, reputation ledger, achievements, activity stream, profile walls, and group enhancements.
3. **Publishing and media:** blogs, gallery, downloads, CMS pages, and rich editor.
4. **Scheduling and discovery:** calendar/events, RSVP, reminders, feed filters, and search integration.
5. **Administration and presentation:** inline moderation, banner placements, promotion rules, dark mode, and advanced polls.
6. **Monetization:** memberships, entitlements, digital products, orders, provider adapters, webhook hardening, refunds and auditability.

## Shared data and security rules

- Use the configured table prefix and phpBB DBAL schema types; add indexes for owner, visibility, status, creation time, and common feed lookups.
- Store UTC timestamps; convert only at presentation boundaries using the user's timezone.
- Enforce privacy and ACL in the query/service layer, not only in templates.
- Never trust client-supplied user IDs, role names, prices, vote totals, reputation totals, or entitlement state.
- Use idempotency keys for payment callbacks and scheduled jobs. Verify webhook signatures and reject replayed events.
- Keep immutable financial and reputation ledgers; calculate or cache totals from ledger entries.
- Sanitize rich content with an allowlist; do not permit arbitrary HTML, JavaScript, CSS, or template execution.
- Provide deletion/export behavior consistent with phpBB account deletion and privacy expectations.
- Avoid N+1 feed queries; batch-load actor, target, permission and aggregate data, and cache only privacy-safe results.

## Acceptance criteria for each feature

A feature is not complete merely because its table or route exists. It must include: migration(s), service layer, controller/routes, ACP/UCP integration where applicable, language strings, Twig templates/assets, ACL permissions, notifications/search integration where relevant, tests, documentation, and upgrade/uninstall or data-retention behavior.

## Current status

Fourteen native core service foundations are committed on `feature/native-community-suite`:

- **Reactions:** reversible `post_reactions` migration, `u_react` permission, Symfony service, and manager operations to add/replace/remove a member's reaction and read per-post counts. Read ACL is checked before accessing a post.
- **Topic tags:** reversible `topic_tags` migration, `u_tag_topics` permission, Symfony service, and manager operations to normalize and replace up to 10 tags, retrieve tags for a readable topic, and find readable topics by tag.
- **Reputation:** append-only `reputation_entries` ledger with a composite source identity to prevent duplicate events, bounded point changes, self-award prevention, and score/history queries.
- **Achievements:** definition and award tables, administrator-only definition/award operations, unique one-time awards per member, and member achievement retrieval.
- **Activity stream:** event store with source-identity uniqueness, public/member/private visibility, and profile-scoped feed filtering.
- **Profile walls:** visitor-message storage, posting permission, profile visibility checks, and author/profile-owner/admin deletion controls.
- **Blogs:** owner-controlled draft/publish lifecycle, per-entry public/member/private visibility, and permission-checked comments.
- **Galleries:** album ownership and visibility with media rows referencing phpBB-managed attachments.
- **Downloads:** administrator-managed categories, member submissions, pending/approved workflow, and attachment references.
- **Community groups:** group creation, public/member/private metadata, open/approval/invite join policies, membership requests, owner approval, and owner-protected membership.
- **CMS:** administrator-managed page records, unique URL slugs, draft/publish state, and revision snapshots.
- **Calendar:** timezone-validated events, recurrence metadata, upcoming-event queries, and per-member RSVP records.
- **Advanced polls:** native poll records attached to readable topics, multiple selections, 255-character option-label validation, configurable choice limits, optional closing times, revote policy, hidden/public voter identity policy, aggregate results, and forum-level `f_vote` enforcement when casting ballots.
- **Rich editor foundation:** a core preview service using phpBB's configured s9e parser and renderer, preserving BBCode policy, custom BBCodes, censoring, URL filtering, mentions, and per-user rendering settings.

These are service/data-layer foundations, not complete end-user features. Automatic achievement criteria evaluation, reputation reversal/moderation workflows, activity-event producers, richer profile privacy settings, download delivery accounting, multi-question poll forms and poll UI, full editor toolbar/client-side composition, draft autosave, recurrence expansion and event reminders, CMS content sanitization and page layout blocks, controllers/routes, forms and CSRF integration, language strings, Twig UI, ACP configuration, automated tests, and runtime migration verification remain outstanding. Continue to treat every item as incomplete until its full acceptance criteria are met.


## Competitive benchmark: Invision Community

This comparison is a product-capability benchmark, not a claim of implementation parity. It is based on Invision Community's public platform-features, homepage, and pricing pages reviewed in December 2026. Plan-gated Invision capabilities are identified where its pricing page makes that distinction. Re-check vendor packaging before making purchasing or parity claims.

| Capability area | Invision Community publicly advertises | phpBB core / this branch assessment |
| --- | --- | --- |
| Forums and structured discussions | Forums, solved answers, helpful voting, topic summaries, live engagement | phpBB already provides the forum foundation. This branch adds reaction, tag, and advanced-poll service foundations; solved-answer workflows, helpful-vote ranking, topic summaries, and live-presence UI are not delivered by this branch. |
| Blogs, media, files | Blogs, media galleries, versioned downloads and member feedback | Blog, gallery, and download service/data foundations exist. Full member-facing workflows, media processing, version history, delivery accounting, and moderation UX remain incomplete. |
| Clubs and groups | Sub-communities with their own forums, galleries, calendars, and membership models | Group metadata and membership-policy foundation exists. Group-owned content spaces and unified club navigation/permissions remain to be built. |
| Events | RSVPs, venue lookups/maps, repeating schedules, iCalendar import/export and reminders | Calendar/event and RSVP foundation exists. Recurrence expansion, venue/map integration, feed import/export, reminder delivery, and complete event UI remain outstanding. |
| Publishing and CMS | Page Builder, dynamic pages, content blocks, custom databases, articles and knowledge bases | CMS page/revision foundation exists. Safe rendering, block/widget framework, visual page builder, custom database records, and publishing UI remain outstanding. |
| Gamification | Reputation, achievements, ranks/badges, quests, leaderboards, expert identification | Reputation and achievement foundations exist. Automatic criteria evaluation, quests, leaderboard UI, expert scoring/following, and full moderation/reversal workflows are not yet implemented. |
| Moderation and trust | Moderation queues, member warnings/acknowledged alerts, topic assignments, moderator workload metrics | phpBB has existing moderation and ACL foundations. This branch does not yet provide a unified moderation queue, warning/acknowledgement workflow, assignment queues, or workload analytics. |
| Courses and learning | Courses, lessons, progress, quizzes and certificates | No course/LMS subsystem is present in the current feature map. This is a major capability gap versus Invision's advertised learning features. |
| Live engagement | Live Topics for webinars/live Q&A, with conversion to permanent discussions | No equivalent live event/webinar subsystem is present in the current feature map. |
| Monetization | Paid subscriptions/memberships, digital products, recurring billing and entitlements | Membership and commerce are specified as future subsystems, but no committed foundation is listed in the current status. Payment-provider integration, entitlement lifecycle, refunds, and audit controls are all outstanding. |
| Integrations and identity | REST API, webhooks, GraphQL/Zapier, social and enterprise SSO | Not covered by the fourteen foundations listed here. Existing phpBB APIs/authentication should be assessed before adding native integration or SSO layers. |
| Analytics and discovery | Engagement/retention analytics, trending content, content feeds, tag discovery, newsletters | Tags and activity-stream foundations exist. Analytics/reporting, trending algorithms, feed widgets, newsletter/digest tooling, and recommendation/discovery UI remain outstanding. |
| Theme and presentation | Live theme editor, responsive page layouts, light/dark variants | Dark-mode/style switching is specified, but not listed as a committed foundation. A visual theme editor and responsive page builder are not present in the current feature map. |

### Parity priorities

To close the largest practical gaps without destabilizing phpBB's forum-first strengths, prioritize work in this order:

1. **Finish the existing foundations as real features:** controllers/routes, forms and CSRF, ACL matrices, templates/assets, language strings, ACP/UCP controls, notifications, and automated tests. Start with polls, events, groups, and downloads because they turn existing foundations into immediately usable community workflows.
2. **Discovery and retention:** unified content feeds, trending/popular content, leaderboards, community-expert signals, digest delivery, and analytics. Reuse phpBB search, notifications, and activity events rather than duplicating them.
3. **Trust and operations:** moderation queues, member warnings/acknowledgement, topic assignment, audit trails, and moderator workload reporting.
4. **Publishing experience:** CMS blocks/page composition, safe article/knowledge-base publishing, and a polished editor with autosave and accessible toolbar controls.
5. **New product verticals:** courses/learning, live topics/webinars, paid memberships, and digital commerce. These require broader lifecycle, billing, privacy, and operational design and should not be represented as simple CRUD modules.
6. **Platform integrations:** documented REST endpoints/webhooks, SSO adapters, import/export, and theme tooling.

The target should be **capability parity where it benefits phpBB users**, not a one-for-one clone of Invision's plan packaging or proprietary UX. Preserve phpBB's open-source, self-hosted, forum-native architecture and make optional verticals independently configurable.


## Enterprise parity programme

The complete target is now tracked in [INVISION_ENTERPRISE_PARITY.md](INVISION_ENTERPRISE_PARITY.md). It maps Invision Community's Enterprise package and inherited lower-tier capabilities to native phpBB acceptance criteria, current branch status, and phased delivery.

Enterprise parity includes more than the fourteen existing service foundations: Q&A/best answers, topic summaries, page and theme builders, courses, quests, live webinars, monetization, APIs/webhooks/GraphQL, SSO, enhanced analytics, trending and expert discovery, AI moderation/tagging adapters, topic assignments, and enterprise operations tooling. The parity document deliberately distinguishes self-hosted software capabilities from human/vendor services such as managed support, consulting, and SLAs.
