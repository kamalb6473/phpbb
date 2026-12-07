# Invision Community Enterprise capability parity

**Target:** open-source, self-hosted phpBB Community Suite  
**Benchmark reviewed:** December 2026  
**Status:** implementation programme and acceptance checklist; checked items are not implied unless verified in code and tests.

This document translates Invision Community's public Enterprise offering into vendor-neutral capabilities for phpBB. Enterprise is custom-packaged and includes the lower-tier product capabilities plus enterprise services. The goal is functional capability parity where appropriate, not copying proprietary code, UI, plan limits, branding, or hosted-service packaging.

Reference pages:
- https://invisioncommunity.com/buy/pricing/
- https://invisioncommunity.com/platform-features/
- https://invisioncommunity.com/

## Product principles

1. Build native phpBB services, controllers, forms, templates, migrations, language packs, ACLs, ACP/UCP controls, notifications, and tests.
2. Keep every major application independently configurable and permissioned.
3. Reuse phpBB users, groups, forums, posts, attachments, search, notifications, cron, events, and extension points where possible.
4. Make security, accessibility, privacy, auditability, portability, and self-hosted operation first-class requirements.
5. Do not introduce mandatory proprietary cloud dependencies. AI, video encoding, maps, mail, payments, search backends, and identity providers must have pluggable adapters and graceful local fallbacks.
6. Do not claim parity based only on schema or service foundations. A capability is complete only when its end-to-end workflow, administration, permissions, migration, language, accessibility, and automated tests exist.

## Enterprise feature inventory and acceptance criteria

Legend:
- **Foundation exists:** the current native-suite branch documents a service/data foundation, but this is not end-user feature completion.
- **Existing phpBB core:** phpBB has related infrastructure; the Enterprise workflow still needs assessment or extension.
- **Gap:** no completed equivalent is listed in the current branch feature inventory.
- Status labels are conservative and should be updated only after code review and tests.

### A. Community applications and content

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Discussion forums | Forums, topics, posts, subscriptions, moderation, attachments, search, polls and granular permissions. | Existing phpBB core |
| Questions and answers | Mark accepted/best answer; helpful/unhelpful voting; configurable reputation effects; solved filters and reports. | Gap |
| Topic summaries | Opt-in summary of long discussions with source post references, moderation controls and clear AI disclosure when generated. | Gap |
| Articles and knowledge base | Article hierarchy, categories, version history, drafts, review/publish workflow, related content, revisions and search indexing. | CMS foundation; workflow incomplete |
| Blogs | Personal and group blogs, drafts, comments, tags, categories, moderation and feeds. | Foundation exists |
| Events | Event pages, time zones, venues, capacity, waitlists, RSVP states, reminders, recurrence and post-event discussions. | Calendar foundation; workflow incomplete |
| Event/webinar live topics | Real-time moderated chat/Q&A, attendee presence, timestamps, stream embeds, notifications, archive and conversion into a permanent searchable topic. | Gap |
| Galleries | Albums, photos/videos, comments, reactions, privacy, moderation, upload processing, thumbnails and metadata. | Foundation exists |
| AI image moderation | Configurable provider adapter, quarantine/review queue, confidence thresholds, appeal path, audit logs and safe fail-closed behavior. | Gap |
| AI image object tagging | Optional pluggable tagging, editable tags, opt-out/privacy controls, searchable metadata and deletion lifecycle. | Gap |
| Downloads and releases | Versioned files, release notes/changelogs, checksums, compatibility metadata, reviews, feedback, download permissions and delivery accounting. | Foundation exists; release/version workflow incomplete |
| Clubs / community groups | Member-created spaces with ownership, invitations, join requests, roles, group-specific forums, events, blogs, galleries, files and privacy settings. | Foundation exists; content-space integration incomplete |
| Courses and learning | Courses, sections, lessons, video/text content, progress, prerequisites, quizzes, grading, certificates, badges, group/subscription gating and lesson discussions. | Gap |
| Quests | Admin-defined journeys, steps, eligibility, completion evidence, rewards, event links, progress and anti-abuse controls. | Gap |
| Digital products | Product catalogue, file delivery, access entitlements, version updates, receipts, refunds/revocations and audit history. | Gap |
| Paid subscriptions | Recurring plans, trials, renewals, grace periods, cancellations, refunds, entitlement/group sync, payment webhooks and reconciliation. | Gap |

### B. Engagement, discovery and gamification

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Reactions | Configurable reaction types, ACL-aware display, abuse controls and notification integration. | Foundation exists |
| Live engagement | Accurate active-reader presence and optional typing indicators with privacy controls, expiry and low-overhead transport. | Gap |
| Trending content | Configurable real-time ranking and historical trends with spam resistance, time windows and explainable signals. | Gap |
| Community experts | Explainable expert scores from accepted answers, helpful votes, response quality and recency; opt-out and moderator override. | Gap |
| Reputation | Configurable awards/deductions, reasons, moderation reversal, audit trail and anti-gaming safeguards. | Foundation exists; automation/reversal incomplete |
| Achievements, ranks and badges | Rule engine, scheduled/event-driven evaluation, revocation, badge display and audit trail. | Foundation exists; automatic evaluation incomplete |
| Leaderboards | Time-bounded and all-time leaderboards with privacy controls and opt-out. | Gap |
| Topic tags and discovery | Tag synonyms, moderation, tag landing pages, related content and search integration. | Foundation exists; UI/workflows incomplete |
| Notifications and digests | Granular per-channel preferences, email digests, in-app notifications, push adapters, quiet hours and unsubscribe controls. | Existing core plus web-push foundations; suite-wide digest UX incomplete |

### C. Moderation, safety and community operations

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Moderation queues | Unified queue for reports, pre-moderated content, image review, edits and deleted content; bulk actions and audit. | Existing core; unified workflow gap |
| Member warnings and alerts | Reusable sanctions, expiry/escalation, private staff notes, acknowledgement tracking, appeals and member-visible history controls. | Existing core warning features require assessment; workflow enhancement gap |
| Topic assignments | Assign questions/topics to staff or experts, SLA/first-response tracking, queues, reminders and workload reporting. | Gap |
| Helpful voting and accepted answers | Per-post helpful votes, accepted solution, duplicate marking, anti-brigading and reports. | Gap |
| AI spam protection | Pluggable classification at registration/content submission, rate limits, explainable reasons, false-positive review and local heuristics fallback. | Gap |
| Enterprise audit and compliance | Append-only security/admin audit events, retention policies, export, data subject workflows and configurable privacy controls. | Partial existing logs; compliance workflows gap |
| Moderator delegation | Forum/club/page-scoped delegated roles with least privilege and explicit permission tests. | Existing ACL core; richer scope integration needed |

### D. Publishing, page building and themes

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Full page builder | Responsive drag-and-drop page layouts, content blocks, reusable layouts, preview, draft/publish and access rules. | CMS foundation; builder gap |
| Dynamic content blocks | Safe blocks for forums, blogs, galleries, downloads, events, leaderboards, courses and feeds with cache invalidation. | Gap |
| Custom content databases | Admin-defined fields, validation, records, permissions, revision history, import/export and search indexing. | Gap |
| Theme editor | Live preview, design tokens, colors, typography, spacing, responsive previews and accessible contrast checks. | Gap |
| Dark/light themes | Per-user preference and theme variants with system preference support. | Specified; implementation status to verify |
| Rich editor | Accessible toolbar, media embeds, mentions, drafts/autosave, upload progress, mobile composition and sanitization. | Foundation exists; UI/autosave incomplete |

### E. Platform, integrations and identity

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| REST API | Versioned API, OAuth scopes, rate limits, pagination, idempotency, error contracts and API documentation. | Gap / assess existing phpBB API |
| Webhooks | Signed events, retries/backoff, replay protection, delivery logs and admin-managed endpoints. | Gap |
| GraphQL | Optional schema over supported resources, query depth/cost limits, auth scopes and persisted-query option. | Gap |
| Automation integrations | Generic webhook/API adapter and documented automation recipes; no vendor lock-in. | Gap |
| SSO | OIDC and SAML adapters, account linking, just-in-time provisioning, logout, role/group mapping and safe account recovery. | Existing auth providers need assessment; enterprise adapters gap |
| Custom identity integration | Stable provider interface, documented lifecycle hooks, test harness and example provider. | Gap |
| Search | Relevance tuning, facets, tag/content-type filtering, optional external search adapter and permission-safe results. | Existing search core; enhanced discovery gap |
| Migration and portability | Import tools, dry-run, resumable batches, mapping reports, attachment verification, rollback strategy and export of all owned data. | Gap |
| Staging | Documented repeatable staging deployment, safe data anonymization, config separation and production promotion checklist. | Deployment documentation gap |
| Video encoding | Queue-based adapter, format profiles, thumbnails, retry handling, quotas and original-file retention policy. | Gap |

### F. Analytics, reporting and enterprise operations

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Analytics basics | Member/content trends, new/returning members, engagement, top content and export. | Gap |
| Full analytics | DAU/MAU, retention cohorts, author diversity, first response time, solved rate, moderation load, event funnels and configurable date ranges. | Gap |
| Event instrumentation | Privacy-aware first-party event schema, consent controls, retention, export and optional Google Tag Manager adapter. | Gap |
| Historical trends | Time-series aggregation, retention policy, backfill and trend comparisons. | Gap |
| Moderation analytics | Queue age, time to first response, resolution time, report categories and staff workload. | Gap |
| Security/compliance operations | Security headers, secure defaults, data retention, privacy export/erasure tools, incident logs and documented hardening. | Existing security infrastructure; end-to-end programme gap |
| Custom branding | Theme tokens, logos, typography, layout and white-label controls without core forks. | Existing style system; visual editor gap |
| Support and managed services | Runbooks, diagnostics, upgrade health checks, moderator training materials and operator playbooks. | Documentation/tooling gap; human services are not software |

## Enterprise-only services: software equivalents

The following Enterprise benefits are human/vendor services, not product modules. phpBB cannot honestly claim to include a vendor's staff or SLA. It can provide self-hosted equivalents:

- **Consulting and account management:** architecture guides, deployment assessment templates, upgrade planning and operator runbooks.
- **Active community management:** moderation queues, configurable automations, escalation policies and auditable actions.
- **Moderator training:** built-in help, role-specific manuals, sandbox exercises and sample moderation scenarios.
- **Enterprise support SLA:** no bundled support promise; publish support policies separately if an operator chooses to offer them.
- **Custom theme and integrations:** stable theme APIs, extension points, example integrations and compatibility tests.
- **Custom security/compliance:** security documentation, auditability, privacy controls and pluggable identity/storage services; compliance certification must not be implied.
- **Managed upgrades/maintenance:** repeatable update tooling, health checks, backup verification and extension compatibility reports.

## Delivery programme

Work in independently reviewable, migration-safe milestones. Avoid creating one giant release or claiming all capabilities are complete at once.

### Phase 0 — quality and architecture gates

- Establish a feature registry and status dashboard tied to tests.
- Verify every existing native-suite migration on supported database engines.
- Add unit, integration, functional, permission-matrix and upgrade-path tests.
- Define shared event, notification, audit, entitlement, file-processing and API contracts.
- Document supported phpBB versions, PHP versions, database engines and extension compatibility.
- Require CSRF protection, ACL checks, input validation, output escaping, rate limits and audit events for every write workflow.

### Phase 1 — finish existing foundations

- Advanced polls: multiple questions per topic, UI, closing, results, voter privacy and complete tests.
- Groups/clubs: group-owned forums/content, membership workflows and scoped permissions.
- Calendar/events: recurrence expansion, time zones, waitlists, notifications, RSVP UI and iCalendar import/export.
- Downloads/galleries/blogs: complete upload, moderation, versioning, delivery and user-facing workflows.
- Activity stream, reputation, achievements, reactions and tags: event producers, automation, UI and privacy.
- CMS and rich editor: safe block rendering, revisions, publishing controls, autosave and accessible editing.

### Phase 2 — trust, discovery and engagement

- Q&A best answers and helpful voting.
- Unified moderation queues, warnings/acknowledgement and topic assignments.
- Trending content, experts, leaderboards, topic summaries and live engagement.
- Notification digests and operational dashboards.

### Phase 3 — publishing and learning

- Page builder, dynamic blocks, custom content databases and theme editor.
- Knowledge base/article workflows.
- Courses, lessons, quizzes, progress, certificates and course discussions.
- Quests and event-linked journeys.

### Phase 4 — enterprise platform and monetization

- REST API, webhooks, OAuth scopes and optional GraphQL.
- OIDC/SAML SSO and group synchronization.
- Subscription billing, digital products, entitlements and payment-provider adapters.
- Analytics/reporting, video encoding and AI moderation/tagging adapters.
- Migration, staging, audit and compliance operator tooling.

## Definition of done for every capability

A feature is not complete until all applicable items are checked:

- [ ] Database migration is reversible where feasible and tested on supported DB engines.
- [ ] Service layer has unit tests and clear transaction/concurrency behavior.
- [ ] Controllers/routes validate requests and enforce CSRF.
- [ ] ACLs cover read/create/edit/delete/moderate/manage paths and are tested for guests, members, moderators and administrators.
- [ ] Forms/templates are responsive, accessible, localized and have empty/error/success states.
- [ ] ACP/UCP configuration and permission settings exist where required.
- [ ] Notifications, activity events, audit records and search indexing are integrated.
- [ ] Privacy, retention, export and deletion behavior are documented.
- [ ] Abuse controls, rate limits, quotas and failure handling are implemented.
- [ ] Functional and upgrade tests pass; CI status is recorded.
- [ ] Documentation describes configuration, operations, compatibility and limitations.

## Release policy

Use capability-specific release notes and a public status table. Never label the entire suite "Enterprise parity complete" while any critical workflow, migration, permission test, or operational requirement remains unfinished.


## E. Identity, social login, and cloud infrastructure parity

| Capability | Target behavior / acceptance criteria | Current branch assessment |
| --- | --- | --- |
| Social login | First-class login/register with Google, Apple, Microsoft, GitHub, and Discord; configurable providers, scopes, consent, provider button order, and account linking/unlinking. | Existing phpBB OAuth infrastructure includes Google, Facebook, and Twitter services and UCP account linking. Modern provider coverage and lifecycle/security audit remain required. |
| OpenID Connect | Generic OIDC relying-party support with discovery, authorization-code + PKCE, state/nonce validation, JWKS rotation, issuer/audience checks, and verified identity policy. | Gap beyond existing provider-specific OAuth services; audit before extending. |
| SAML SSO | Enterprise SAML service-provider support with signed assertion validation, metadata/key rotation, replay prevention, JIT provisioning, and group mapping. | Gap / planned enterprise integration. |
| Account lifecycle | Safe linking/unlinking, duplicate identity prevention, recovery when a provider is removed, deprovisioning, and auditable changes. | Existing UCP linking foundation; end-to-end behavior and tests need audit. |
| Object storage | Pluggable local and cloud storage for attachments, avatars, backups, galleries, and downloads. | Existing storage abstraction and local provider/adapter; inspected service configuration registers local storage only. |
| Amazon S3 | S3 adapter with region/bucket/endpoint configuration, IAM role or secret credentials, streaming, multipart uploads, checksums, signed URLs, encryption, and lifecycle controls. | Gap; storage adapter architecture is reusable. |
| S3-compatible providers | Cloudflare R2, MinIO, Backblaze B2, Wasabi, and compatible endpoints, with provider-specific capability documentation and contract tests. | Gap. |
| CDN and private delivery | Optional CDN/custom domain, short-lived signed delivery, ACL enforcement before URL issuance, cache invalidation, and private-object protection. | Gap. |
| Storage migration | Dry-run and resumable local-to-cloud migration, checksum verification, retry queue, cutover/rollback, and orphan cleanup. | Gap. |
| Public/member blogs | Public author/blog pages, entries, drafts, comments, categories/tags, moderation, RSS/Atom, sitemap, structured metadata, and access-safe search/feed integration. | Blog manager foundation supports draft/published and public/member/private visibility; end-user routes, UI, feeds, SEO, and tests remain incomplete. |

### Integration-specific security and operations acceptance

- OAuth/OIDC: validate state, nonce, issuer, audience, redirect URI, and PKCE; protect client secrets and tokens; never merge identities solely on an unverified email; rate-limit callback and linking attempts.
- SAML: validate signatures, issuer, audience, recipient, time bounds, and replay; support certificate rollover and explicit attribute/group mapping.
- Object storage: use least-privilege credentials, redact secrets, require TLS, validate checksums, handle partial failures, and never bypass phpBB attachment ACLs when generating signed URLs.
- Cloud migration: verify every object before cutover, keep source files until verification passes, provide resumable retry and rollback, and log outcomes without exposing credentials.
- Provider compatibility: distinguish API-compatible from fully tested. Maintain an adapter contract suite and publish tested provider/version combinations.
