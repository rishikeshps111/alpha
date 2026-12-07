# Lucky Draw app API

All endpoints require `Authorization: Bearer <token>` and use `Asia/Kolkata` for draw dates and times.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/api/lucky-draws/games` | Enabled game choices for the 200/300 screen |
| GET | `/api/lucky-draws/next-date?game_id=1` | Next upcoming draw date for an enabled game |
| GET | `/api/lucky-draws/winners-history?month=2026-12&date=2026-12-03` | Completed winners across all games; month defaults to the current month and date is optional |
| GET | `/api/lucky-draws?date=2026-12-10&game_id=1` | Draws on a date; `date` defaults to today and `game_id` is optional |
| GET | `/api/lucky-draws/{id}` | Draw details and the authenticated user's `entry_status` |
| POST | `/api/lucky-draws/{id}/entries` | Submit one multipart `file` (JPG or PNG, up to 5 MB) |
| GET | `/api/lucky-draws/{id}/wheel` | Live approved-user wheel before draw time; saved wheel and winner afterwards |

The list response returns HTTP 404 with `status: false`, `data: []`, and `message: "No lucky draws"` when no draws match the selected date and game, including an unknown game ID. Each matching draw includes `id`, `game_id`, `game_name`, `draw_date`, `draw_time`, `draw_at`, `status`, `entry_status`, and `winner`. The list and wheel APIs return `status: "Lucky Draw Not started"` for pending draws and `status: "Lucky Draw Completed"` for completed draws. Other statuses retain their stored values; the draw detail API still returns stored status values. The entry response includes the authenticated `user_id`, name, distributor ID, and `approval_status: "pending"`. The app must not send a user ID or derive participation approval itself.

The next-date endpoint requires `game_id` and returns `{ "status": true, "data": { "date": "YYYY-MM-DD" } }`. It includes a draw later today in Asia/Kolkata and otherwise returns the earliest future date with a pending draw. It returns HTTP 404 with `status: false` and `message: "No upcoming lucky draws"` if the game is unknown, disabled, or has no upcoming draw; missing or invalid `game_id` returns HTTP 422.

Winners History returns HTTP 200 with `status: true`, the selected `month`, `timezone: "Asia/Kolkata"`, and a `data` array ordered by draw date and time, newest first. Each result has `id`, `game_id`, `game_name`, `draw_date` (`YYYY-MM-DD`), `draw_time` (`HH:mm`), `display_draw_at`, and a `winner` object with participant ID, user ID, name, and distributor ID. Only completed draws with a recorded winner appear. An empty month returns `data: []`; invalid filters or a date outside the selected month return HTTP 422. Uploaded files remain available only in the admin panel.

Entries and admin approvals close at the draw time. One user can submit once per scheduled draw, and the entry belongs only to the selected draw. A duplicate or late submission returns HTTP 422 with a validation error. Only approved entries are placed on the wheel. At draw time the server stores the result once; if there are no approved entries, status becomes `closed_no_winner`.

While pending, the wheel response contains approved `segments` (ordered `index`, `participant_id`, `user_id`, `name`, `distributor_id`), `current_angle_degrees`, `rotation_speed_degrees_per_second` (73), millisecond-precision `server_now`, and `draw_at`. Poll every few seconds and update the segments when approvals change. Start rendering and rotating when the screen opens: advance the angle clockwise from `current_angle_degrees` at the stated speed, using `server_now` to offset the device clock. Clamp animation at `draw_at`, then fetch the finalized response. The server does not stream animation frames.

Segment 0 starts centered at the right-side arrow before rotation. Segments are laid out clockwise by index. At draw time the server freezes the angle, snapshots approved segments, and records whichever segment is under that arrow. The finalized response contains the saved `segments`, `winner`, `winning_segment_index`, `stop_angle_degrees`, and `finalized_at`; use the saved stop angle when rendering the stopped wheel. Repeated requests return the same result. No approved segments means `closed_no_winner` and a null winner/angle.

Admin review, individual deletion, and file actions are available under `/admin/lucky-draw/{id}/participants`; uploaded files are private and are served only through authenticated admin routes. The recorded winner cannot be deleted individually. Completed draw participant pages show the winner's name, distributor ID, and uploaded file actions. A cleanup migration removes identifiable copied entries from pending draws while preserving completed draw history.
