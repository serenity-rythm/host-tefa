```diff
LOG UPDATE 07/12/2026 - Approval-Gated Uploads & Cleaner User View

+ NEW: Re-upload requests: once a site is live, students send new code (.zip or Git) for admin approval. The site keeps running its current version until then
+ NEW: Admin review panel: approve or reject upload requests with a reason, plus a request history and "Upload ulang menunggu" badges in the project list
+ NEW: Approval note on the apply form and on the re-upload card
+ NEW: Phone navigation menu. Phones had no menu before
+ NEW: Same layout on every device: cards on phones, tables on larger screens, 44px touch targets, no auto-zoom in forms
+ NEW: Student status history with short friendly messages instead of raw logs
+ NEW: HOSTING_STUDENT_VIEW_DB switch to show database credentials to students again
* CHANGED: Re-deploy no longer runs instantly. It needs admin approval
* CHANGED: Student database card shows only "Aktif". Admins handle credentials
* CHANGED: Failed deploys show a generic message to students. Raw errors stay admin-only
* CHANGED: Server jargon removed from student text (aaPanel, VM 2, internal port)
* CHANGED: Footer Mode and Domain now show to admins only
* CHANGED: Small gray text and orange links are darker for readability
! FIXED: Admin log did not color failed entries red
! FIXED: Register page had no link back to login
- REMOVED: Fetch server error log button and route
- REMOVED: Instant student re-deploy route
- REMOVED: phpMyAdmin button from the student view
```
