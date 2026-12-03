Alpha active-chain and admin list update - 18 November 2026
LOCAL CODE ONLY - NOT DEPLOYED

/admin/list-users displays active and inactive users by default. Optional User Status dropdown filters either status; Clear filters resets search and other selections. AJAX, pagination and page-size forms preserve status.

All upline-chain lookups, search and LM/TM/DM counts omit inactive members while continuing through them to active descendants. Sponsors/upline still include the authenticated viewer. Search excludes the viewer. Team's next visible level skips inactive intermediates.

Status changes from admin Edit User, POST /api/team/toggle-status and POST/PATCH /api/user/status now use one transactional service. Deactivating an intermediary moves its direct children to the nearest active ancestor. Inactive descendants stay inactive. Deeper direct relationships and director/star/sponsor fields remain intact. Reactivation retains the existing safe-restoration behavior: restore recorded transfers only if the child is still attached to the temporary upline; keep manual changes.

The missing historical transfer-history migration file has been restored. It creates user_upline_transfers only if absent; existing rows are preserved. No migration or relationship repair was run against the restored local database.

Deployment, when requested: upload all seven code files together, preserve newer server edits, and run only the restored transfer-history migration if the table does not already exist. Clear route/view caches normally. Do not restore databases or bulk-rewrite relationships.

Verification: 22 focused tests / 267 assertions passed against isolated SQLite. Includes rendered admin status lists, API contracts, deep traversal, inactive chains, admin/API deactivation, cycles, restoration/manual changes, search and counts. Real restored-data checks were not rerun because local MariaDB is stopped.
