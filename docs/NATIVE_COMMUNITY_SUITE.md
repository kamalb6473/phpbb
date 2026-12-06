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
- **Advanced polls:** native poll records attached to readable topics, multiple selections, configurable choice limits, optional closing times, revote policy, hidden/public voter identity policy, aggregate results, and forum-level `f_vote` enforcement when casting ballots.
- **Rich editor foundation:** a core preview service using phpBB's configured s9e parser and renderer, preserving BBCode policy, custom BBCodes, censoring, URL filtering, mentions, and per-user rendering settings.

These are service/data-layer foundations, not complete end-user features. Automatic achievement criteria evaluation, reputation reversal/moderation workflows, activity-event producers, richer profile privacy settings, download delivery accounting, multi-question poll forms and poll UI, full editor toolbar/client-side composition, draft autosave, recurrence expansion and event reminders, CMS content sanitization and page layout blocks, controllers/routes, forms and CSRF integration, language strings, Twig UI, ACP configuration, automated tests, and runtime migration verification remain outstanding. Continue to treat every item as incomplete until its full acceptance criteria are met.
