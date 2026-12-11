# AI Usage Log

## 1. Transactional Slot Booking & Seat Limit Enforcement
- **Prompt:** "Write a PHP PDO method to book a gym time slot safely so two users cannot exceed max_capacity at the same time or book the same slot twice."
- **What AI gave:** A `bookSlot()` method using `BEGIN TRANSACTION`, `SELECT ... FOR UPDATE`, and `ROLLBACK`.
- **What I changed and why:** Added an explicit `inTransaction()` check inside the `catch` block before calling `rollBack()` and returned clean JSON-friendly status arrays instead of exposing raw SQL errors.

## 2. Asynchronous Booking Toggle with Fetch (Ajax)
- **Prompt:** "Create a JavaScript Fetch handler that books or cancels a slot without reloading the page and shows a loading spinner."
- **What AI gave:** Basic `fetch()` POST code updating button text.
- **What I changed and why:** Added button disabling during the network request to prevent double clicks, wired up `#ajaxLoader` visibility toggling, and connected it to `updateSlotAvailabilityBadge()`.

## Feature Built Without AI
- **Feature Name:** Real-Time Slot Availability Status Badge (`assets/js/no-ai-badge.js` — `updateSlotAvailabilityBadge`)
- **Description:** Calculates remaining seats (`max_capacity - booked_count`) and dynamically switches Bootstrap badge colors and labels (`Full`, `X spots left`, `X spots open`) both on initial page load and immediately after a Fetch booking or cancellation.