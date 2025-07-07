# Public API — Restaurant Service

This document describes the public endpoints available under `server/api/` intended for external integration (no user login required). Endpoints covered:

- `public_restaurants.php` — list restaurants (GET)
- `public_reservations.php` — create reservation (POST)
- `public_reviews.php` — submit review (POST)

All endpoints return JSON and include CORS headers to allow cross-origin requests.

---

**GET /server/api/public_restaurants.php**

- Purpose: Retrieve all restaurants (public).
- Method: `GET`
- Query parameters: none required. (Optional filters not implemented.)
- Headers: none required. CORS preflight supported.

Response (200):
```
[ { "id": 1, "name": "...", "location": "...", "description": "...", ... }, ... ]
```

Errors:
- 405 Method Not Allowed — non-GET requests.
- 500 Internal Server Error — DB error fetching restaurants.

Example curl:
```bash
curl "https://web-service.free.nf/server/api/public_restaurants.php"
```

---

**POST /server/api/public_reservations.php**

- Purpose: Create a reservation on behalf of an external user (guest or known user).
- Method: `POST`
- Headers: `Content-Type: application/json`

Request body (JSON) — required fields:
- `restaurant_id` (integer) — id of the restaurant
- `date` (string) — reservation date in `YYYY-MM-DD` format

User identification (one of the following):
- `user_id` (integer) — id of an existing registered user; OR
- `guest_email` (string) and optionally `guest_name` (string) — when `guest_email` is provided the API will look up an existing user or create a new guest user (role=`guest`) without a password.

Successful response (201/200):
```
{
  "message": "Reservation successful",
  "reservation_id": 123
}
```

Possible errors:
- 400 Bad Request — missing `restaurant_id` or `date`, or missing user identification.
- 500 Internal Server Error — failed to create guest user or reservation.

Example curl (guest):
```bash
curl -X POST "https://web-service.free.nf/server/api/public_reservations.php" \
  -H "Content-Type: application/json" \
  -d '{"guest_name":"Alice","guest_email":"alice@example.com","restaurant_id":5,"date":"2026-01-05"}'
```

Example curl (existing user):
```bash
curl -X POST "https://web-service.free.nf/server/api/public_reservations.php" \
  -H "Content-Type: application/json" \
  -d '{"user_id":42,"restaurant_id":5,"date":"2026-01-05"}'
```

---

**POST /server/api/public_reviews.php**

- Purpose: Submit a review for a restaurant (guest or known user).
- Method: `POST`
- Headers: `Content-Type: application/json`

Request body (JSON) — required fields:
- `restaurant_id` (integer)
- `rating` (integer) — numeric rating value (e.g., 1-5)

User identification (one of the following):
- `user_id` (integer) — existing user id; OR
- `guest_email` (string) and optionally `guest_name` (string) — API will create or lookup a guest user.

Optional fields:
- `comment` (string)

Successful response (200):
```
{ "message": "Review added", "id": 456 }
```

Possible errors:
- 400 Bad Request — missing `restaurant_id`, `rating`, or user identity.
- 500 Internal Server Error — failed to create guest user or review insertion.

Example curl (guest):
```bash
curl -X POST "https://web-service.free.nf/server/api/public_reviews.php" \
  -H "Content-Type: application/json" \
  -d '{"guest_name":"Bob","guest_email":"bob@example.com","restaurant_id":5,"rating":4,"comment":"Nice place"}'
```

Example curl (existing user):
```bash
curl -X POST "https://web-service.free.nf/server/api/public_reviews.php" \
  -H "Content-Type: application/json" \
  -d '{"user_id":42,"restaurant_id":5,"rating":5,"comment":"Excellent!"}'
```

---

Notes & security considerations:

- These public endpoints allow creating users with `role = "guest"` and no password. Treat guest accounts as limited and consider cleanup/expiration policies in production.
- Inputs are minimally validated; consider adding stricter validation (rating range, date format check, restaurant existence check) before deploying to production.
- Consider adding rate limiting, anti-spam measures, and optional API keys for partner integrations.

If you want, I can add example Postman collection or automated tests for these endpoints.
