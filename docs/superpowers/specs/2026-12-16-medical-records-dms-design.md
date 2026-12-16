# Medical Records Request & Document Access System: Design

Date: 2026-12-16
Status: Phase 6 complete, awaiting approval for Phase 7

## 1. Purpose and scope

Doctors request scanned medical documents. Medical Records processes each request, uploads the scans and publishes them for a limited time. Doctors can share their access with other doctors.

This document settles the data model, access rules and workflow for the whole system. It supplements the original implementation prompt. Where the two differ, section 12 lists the difference and the reason.

Out of scope for now: integration with HOMIS or any other hospital system, email notifications, watermarking.

## 2. Confirmed decisions

| # | Decision |
|---|---|
| 1 | Roles come from `tdh_user.user_priv`, as in `incident-report`. DMS never writes to `tdh_user`. |
| 2 | A doctor is a user with the DMS `doctor` role. Job titles are not considered. |
| 3 | No hospital system integration. Since 2026-12-16 a request has only a title, a category and additional information; there are no patient fields. |
| 4 | Access rules stay simple: a document can be viewed, and optionally downloaded and shared. There are no other patient-record restrictions. |
| 5 | Each document category has its own default access duration. Medical Records can override it when publishing. |
| 6 | Uploads are limited to safe file types. There is no malware scanning; Medical Records is responsible for what it uploads. |

## 3. Stack and structure

The stack follows `incident-report`, on newer versions: Laravel 13 on PHP 8.4, Inertia 2, Vue 3, Vite 6 and Tailwind 3. The timezone is `Asia/Manila`.

Layers: DTO → Form Request → Controller → Service → Repository → Model.

| Layer | Location | Convention |
|---|---|---|
| DTO | `app/DataTransferObjects/<Area>` | `final`, readonly properties, `fromArray()` |
| Form Request | `app/Http/Requests/<Area>` | Validates, authorizes, exposes `toDto()` |
| Service | `app/Services` | Business rules and transactions |
| Repository | `app/Repositories/Contracts` and `app/Repositories/Eloquent` | Interface plus implementation, bound in `RepositoryServiceProvider` |
| Enum | `app/Enums` | Statuses, roles, permissions, activity types, audit actions |

## 4. Users, roles and permissions

### Authentication

Users sign in with their `tdh_user` username and password. The following behaviour is carried over from `incident-report`:

- Only accounts with status `1` can sign in. A session ends as soon as the account is deactivated.
- Login attempts are throttled by username and IP address.
- There is no "remember me", because that token is shared with other systems.
- `tdh_user` models refuse writes. In production, their MySQL account should also be SELECT-only.

### Roles

The syscode is `dms`. `user_priv` allows one row per user per system, so each user has one DMS role.

| `user_priv.level` | Role |
|---|---|
| `doctor` | Doctor |
| `medical_records` | Medical Records personnel |
| `admin` | Administrator |

A user with no `dms` row, or an unrecognised level, cannot use DMS. This differs from `incident-report`, where such users become Staff.

### Permissions

Each role has default permissions, defined in code (`App\Enums\Permission`). Administrators can revoke individual permissions for a user, or grant extra ones, through `user_permissions`. Each permission lists the roles that may ever hold it, so no grant can give an administrator access to patient documents.

| Permission | Doctor | Medical Records | Admin |
|---|:-:|:-:|:-:|
| `requests.create`, `requests.view_own`, `requests.cancel_own` | ✓ | | |
| `documents.access` (use grants and shares) | ✓ | | |
| `documents.share` | ✓ | | |
| `requests.view_all` | | ✓ | ✓ |
| `requests.process` (receive, verify, clarify, complete, close) | | ✓ | |
| `requests.decide` (approve, reject) | | ✓ | |
| `requests.reopen` | | ✓ | |
| `documents.manage` (upload, replace, preview, publish, unpublish) | | ✓ | |
| `access.extend`, `access.revoke` | | ✓ | |
| `documents.restrict` | | ✓ | ✓ |
| `settings.manage`, `document_categories.manage`, `permissions.manage` | | | ✓ |
| `audit.view`, `reports.view` | | | ✓ |

The `documents.access` and `documents.share` permissions also require the Doctor role, so an override cannot turn another user into a recipient.

Administrators can see request details and the workflow timeline. They cannot open documents, attachments or the conversation.

The User Management page lists DMS users and manages their permission overrides. Administrators cannot change their own. Accounts and roles are managed wherever `tdh_user` is maintained.

## 5. Data model

All tables are in the `dms` database. User ID columns point to `tdh_user.users.id`. They are indexed but have no foreign key, because the users are in another database. All other relationships use foreign keys.

### `document_categories`
`id`, `name` (unique), `description`, `access_days`, `is_active`, timestamps

This is the master list of document categories, such as Medical Certificate or Laboratory Results. Administrators maintain it. `access_days` is required and cannot exceed the maximum duration setting. Changing it affects only documents published afterwards.

### `document_requests`
- Identity: `id`, `reference_number` (unique), `requested_by`
- Details: `title`, `document_category_id`, `additional_information` (nullable)
- Workflow: `status`, plus `_by` and `_at` pairs for received, verified, approved, rejected, completed, closed and cancelled; `rejection_reason`, `cancellation_reason`
- Timestamps

A request has no patient fields, by the hospital's choice. Doctors may still name a patient in the title or additional information, so both are treated as confidential: they never appear in notifications or the audit log. Files are attached in Messages, not in the request form.

The reference number is `MRR-<year>-<request id, six digits>`, for example `MRR-2026-000123`. It is built from the row's own ID, so simultaneous submissions cannot collide.

### `request_documents`
One row per logical document.

`id`, `public_id` (ULID, unique), `document_request_id`, `document_category_id`, `title`, `description`, `is_published`, `published_by`, `published_at`, `restricted_by`, `restricted_at`, `restriction_reason`, timestamps

### `request_document_versions`
One row per uploaded file. Rows are never changed or deleted. The highest version number is the current one.

`id`, `request_document_id`, `version`, `original_filename`, `storage_disk`, `storage_path`, `mime_type`, `file_size`, `sha256`, `replacement_reason`, `uploaded_by`, `uploaded_at`

Unique: (`request_document_id`, `version`)

### `document_access_grants`
`id`, `request_document_id`, `user_id`, `can_download`, `can_share`, `granted_by`, `granted_at`, `expires_at`, `revoked_by`, `revoked_at`, `revocation_reason`, `status`, `active_key` (nullable, unique), `expiry_reminded_at`, timestamps

### `document_access_extensions`
`id`, `document_access_grant_id`, `previous_expires_at`, `new_expires_at`, `reason`, `extended_by`, `created_at`

### `document_shares`
`id`, `public_id` (ULID, unique), `document_access_grant_id`, `request_document_id`, `owner_user_id`, `recipient_user_id`, `can_download`, `shared_by`, `shared_at`, `expires_at`, `revoked_by`, `revoked_at`, `revocation_reason`, `status`, `active_key` (nullable, unique), timestamps

### Supporting tables
- `request_activities`: `id`, `document_request_id`, `user_id` (null for system), `activity_type`, `message`, `metadata`, `created_at`
- `request_attachments`: `id`, `public_id`, `document_request_id`, `request_activity_id` (null when attached to the request itself), file columns, `uploaded_by`, `created_at`
- `audit_logs`: `id`, `user_id`, `action`, `entity_type`, `entity_id`, `metadata`, `ip_address`, `user_agent`, `created_at`
- `system_settings`: `setting_key` (unique), `setting_value`, `updated_by`, timestamps
- `user_permissions`: unique (`user_id`, `permission`), `type` (`grant` or `revoke`), `updated_by`
- `notifications`: Laravel's standard table, kept on the `dms` connection

### Preventing duplicate grants
While a grant is active, `active_key` holds `<document id>:<user id>`. For a share it holds `<grant id>:<recipient id>`. It is cleared on expiry or revocation. The unique index then allows one active row and any number of past rows, even when two requests arrive together.

If a grant has expired but the scheduled job has not marked it yet, creating a new grant first closes the old one in the same transaction.

## 6. Document access rules

`DocumentAccessService` is the only place these rules exist. Policies, controllers and listings all use it.

### Viewing
A doctor can view a document when every condition holds:

1. The account is active, has the Doctor role and has `documents.access`.
2. The document is published and not restricted.
3. One of these applies:
   - The doctor has a grant that is active, not revoked and not expired.
   - The doctor has a share that is active, not revoked and not expired, **and** the grant it came from also passes those checks, **and** the doctor who shared it still has an active account, the Doctor role and `documents.access`.

Expiry is compared with the current time on every request. The stored `status` is for display and never grants access by itself.

### Downloading and sharing

| Action | With an original grant | With a share |
|---|---|---|
| View | Always | Always |
| Download | If the grant has `can_download` | If both the share and the grant have `can_download` |
| Share | If the grant has `can_share` and the doctor has `documents.share` | Never |

Medical Records sets download and sharing when publishing. The starting defaults are sharing on and download off, and administrators can change them.

View-only means DMS provides no download action and refuses the download route. It cannot stop someone from saving or photographing what is on their screen.

If a doctor has both a grant and a share for a document, the original grant is used.

### Access duration
The publish form starts with the default days of the document's category. Medical Records can change it to another listed choice or a custom number, up to the maximum duration. The grant's audit entry records the category default and the days actually given.

### Expiration
- **Calendar days (default):** access ends at 11:59:59 PM on the last day. Seven days granted on December 16 ends on December 23.
- **Exact days:** access ends the same number of 24-hour periods after granting.
- A share's expiry is capped at the grant's expiry when it is created, and the grant is checked again at each access.

### Extending, revoking and replacing
- Only an active grant can be extended. The new expiry must be later than the current one and within the maximum duration, counted from the day of the extension.
- Extending a grant does not extend its shares.
- An expired or revoked grant is never revived. Medical Records issues a new one, and old shares stay ended.
- Revoking a grant ends its shares immediately and marks them revoked in the same transaction. Revoking one share affects only that recipient.
- The doctor who created a share, or Medical Records (with a reason that only staff can read), can revoke it. The recipient is notified, and so is the sharing doctor when Medical Records does it.
- If the sharing doctor loses access to DMS, their shares stop working at once. The shares are not marked revoked, so they work again if that access is restored before they expire.
- Unpublishing or restricting a document blocks all doctor access without changing the grants. Republishing restores any access that has not expired.
- Replacing a file adds a version. Doctors always receive the current version; only Medical Records can open older ones.

### Medical Records preview
Staff with `documents.manage` can preview files to check scans before and after publishing. This is a separate route and policy from doctor access, and every preview is audited.

### Serving files
- Files are stored on a private disk outside the web root, under random names.
- Every view or download goes through an authenticated, rate-limited route that checks access first. DMS issues no signed or public URLs.
- Responses are sent with `no-store` and `nosniff`, so browsers do not cache the file.
- URLs use the document's ULID. A document the user cannot access returns the same 404 as one that does not exist, and the attempt is audited.
- File paths and stored names never reach the browser.

### Listings
Document lists, Shared with Me, dashboards and search use one repository scope that mirrors the viewing rules. Tests confirm that everything a list offers to open passes `canViewDocument`.

Doctors also see a history of their own expired and revoked access. It shows the document title, dates and status, and has no link to the file. Shared with Me lists every share a doctor received, with who shared it, the dates and the status. It names neither the request nor the patient, because requests hold no patient fields. A recipient can report a problem; it is added to the history of the request, and Medical Records is notified.

## 7. Request workflow

Request status and document access are separate. Closing a request never ends access, and expired access never changes a request.

| From | To | By |
|---|---|---|
| (new) | Submitted | Doctor |
| Submitted | Received | Medical Records |
| Received | Under Verification | Medical Records |
| Under Verification | For Clarification | Medical Records |
| For Clarification | Under Verification | Doctor's response, or Medical Records |
| Under Verification | Approved or Rejected (reason required) | `requests.decide` |
| Approved | Processing | Medical Records |
| Processing | Document Published | Automatic, when a document is published. Medical Records can do it manually on a reopened request that already has a published document. |
| Document Published | Completed | Medical Records |
| Completed | Closed | Medical Records |
| Submitted, Received, Under Verification, For Clarification | Cancelled | Requesting doctor |
| Rejected, Completed, Closed | Under Verification | `requests.reopen` (reason required) |

The browser names an action (`App\Enums\RequestAction`), never a status. Reopening clears the earlier decision from the request; the timeline keeps it.

Any other transition is refused. `RequestWorkflowService` locks the request row, checks the transition, updates the status and writes the activity and audit entries in one transaction. Notifications go out after it commits.

Rules for publishing and every later change to a document:

- The request moves from Processing to Document Published through `RequestWorkflowService`, in the same transaction.
- The request row is always locked before the document row.
- Publishing again keeps access that is still running, with its original end date. New access is given only when the earlier one has ended.
- Never clear `published_at` when a document is unpublished or restricted, because it records that the document once went out.

More documents can be published while a request is in Document Published. Uploads are allowed only in Processing and Document Published. Replacing a file, or publishing again a document that was taken down, is also allowed when the request is Completed or Closed. A document's title, description and category can be edited until it is first published.

## 8. Conversation and activity

Each request has one thread, open to the requesting doctor and to Medical Records staff with `requests.view_all` and `requests.process`. Doctors who only hold a share cannot see the request or its thread.

Messages and system activities share a table but have different types. No one can edit or delete either. The thread closes to new messages when the request is Closed, Rejected or Cancelled.

The page does not refresh the thread by itself, because polling would keep an unattended session signed in. Up to three files can be attached at a time.

Attachments follow the same access rules as the thread and the same file-serving rules as documents.

## 9. Uploads

- Only these types are accepted: PDF (`.pdf`), JPEG (`.jpg`, `.jpeg`) and PNG (`.png`). Everything else is refused, including TIFF, `.exe`, scripts, Office files and archives.
- The extension and the detected file content must both match, so a renamed `.exe` is refused.
- File names with an executable or script extension anywhere in them, such as `scan.exe.pdf`, are refused.
- The list is fixed in code. Administrators cannot add types through settings.
- The same rules apply to request and conversation attachments.
- The size limit is a setting, starting at 20 MB per file.
- A checksum is stored for each file.
- Files are not scanned for malware. A valid PDF can still carry harmful content, and the type check does not detect that.
- If the database transaction fails, the stored file is removed.

## 10. Settings, notifications and audit

### Settings

| Setting | Starting value |
|---|---|
| Duration choices | 1, 3, 5, 7, 15, 30 days |
| Maximum duration, for category defaults and overrides | 30 days |
| Custom duration allowed | Yes |
| Extensions allowed | Yes |
| Count in calendar days | Yes |
| Sharing allowed across the system | Yes |
| Download allowed by default | No |
| Sharing allowed by default | Yes |
| Expiry reminder | 1 day before (0 to 30, 0 turns it off) |
| Maximum upload size | 20 MB |

Turning off system-wide sharing blocks new shares. Existing shares continue until they expire or are revoked.

### Notifications
Notifications appear in the app and cover the events in the original prompt. They contain the reference number but no patient details, so they can later be sent by email. The bell shows the latest ones and the Notifications page lists them all.

The doctor who requested a document is reminded once before access ends. Extending the access allows one new reminder. No reminder is sent when access was given for no longer than the reminder period, or when the document is taken down. Doctors who received a share are not reminded.

Administrators are notified when one person reaches 10 refused attempts within an hour.

### Monitoring and reports
- **Document Access** (Medical Records and administrators): access that is open, ending within 3 days or ended, with a search.
- **Reports** (`reports.view`): requests and access in a period, by category, department and doctor, with the typical (median) time from request to first access, unfinished requests and user activity. Reports never name documents or patients.
- **Audit Log** (`audit.view`): every entry, filtered by person, request, action and date. It is read only.

### Scheduled jobs
One command marks expired grants and shares and records each expiry once. Another sends reminders, every ten minutes. Access security does not depend on either.

### Audit
Every event in the original prompt is audited, including refused access. Entries record the user, action, related record, the grant or share used, IP address and user agent. They never contain patient names, file contents or message text.

The application cannot update or delete audit entries. In production, the DMS database account should also have no UPDATE or DELETE rights on `audit_logs`.

## 11. Testing

Tests run on in-memory SQLite with a replica of the needed `tdh_user` tables. They never touch real databases and use invented patients.

All 12 tests from section 2.1-G of the prompt and the scenarios in section 17 are required. Additional tests cover:

- Revoking a grant and issuing a new one does not revive old shares.
- A recipient cannot re-share.
- View-only access cannot use the download route.
- A grant past its expiry is refused even when its status is still `active`.
- A second active grant or share is refused by the database.
- The category default is applied on publishing, and an override replaces it up to the maximum.
- Disallowed, renamed and double-extension files are refused.
- Every listed document passes `canViewDocument`.
- Non-DMS users and administrators cannot open documents.

SQLite does not support row locking, so concurrent publishing and sharing will also be checked against a separate MySQL test database before release.

## 12. Differences from the original prompt

| Original | This design | Reason |
|---|---|---|
| `patient_id` on requests | No patient fields | Requests were simplified to title, category and additional information |
| `document_shares` linked by owner | Linked to a specific grant | Old shares cannot come back to life |
| `version` on `request_documents` | Separate versions table | Replacing a file keeps existing access |
| Only grant or share holders can view | Medical Records can also preview, with auditing | Staff must check their scans |
| Admin manages users and roles | Admin manages permissions only | Roles come from `tdh_user` |
| No cancelled status | `Cancelled` added | Cancellation is a required action |
| One system-wide default duration | One default per document category | Hospital decision |
| Malware scanning where possible | File type restrictions only | Hospital decision |
| Signed URLs optional | Not used | A link can never outlive a revocation |

## 13. Phases

Work stops for approval after each phase.

1. **Foundation:** frontend and authentication setup, document category management, per-user permissions, schema, models, enums, DTOs, repositories, permissions, settings, audit logging, and `DocumentAccessService` with its policies and tests
2. **Requests:** submission, queues, workflow, details page, conversation
3. **Documents:** upload, versions, preview, publishing with category default and override, secure viewing
4. **Access:** duration settings, expiry jobs, extension, revocation, restricting a document, giving new access to a published document, history
5. **Sharing:** share action, Shared with Me, share revocation
6. **Notifications and dashboards:** reminders, reports, administration pages. The home page for each role, the notification bell and the lighter design were brought forward and done after Phase 3, at the hospital's request
7. **Hardening:** security, concurrency and performance checks

## 14. Required outside the code

- Add `user_priv` rows with syscode `dms` for each user.
- Run DMS on PHP 8.4. Laravel 13 is installed with packages that need it, so PHP 8.2 cannot serve the system.
- Set `upload_max_filesize` to at least 25M and `post_max_size` to at least 64M in PHP. Documents are limited to 20 MB, and a message can carry three files of 20 MB each.
- Run Laravel's scheduler every minute through Windows Task Scheduler: program `<PHP 8.4 folder>\php.exe`, arguments `artisan schedule:run`, start in the DMS folder. Keep `CACHE_DRIVER=file`, which stops two runs from overlapping.
- Keep antivirus software running on the computers used to scan and upload.
- Provide the list of document categories and the default days for each.
- Use HTTPS, disk encryption and backups for the production server and stored files.
