# BookReady

Multi-site WordPress booking plugin with Stripe payments, staff management, and shortcode-based admin and public UIs.

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.1+ |
| WordPress | 6.x+ |
| Multisite | Enabled (network plugin) |
| Composer | 2.x |
| Node.js | 18+ |
| npm | 9+ |

## Installation

### 1. Network activate

1. Upload the plugin folder to `wp-content/plugins/bookready/` (or install `bookready-v1.0.0.zip` via **Plugins → Add New** on the network).
2. In **Network Admin → Plugins**, **Network Activate** BookReady.
3. New subsites are provisioned automatically (database tables and `bookready_admin` capability).

### 2. Install PHP dependencies

From the plugin directory:

```bash
composer install --no-dev
```

This installs `stripe/stripe-php` into `vendor/` and loads classes via Composer autoload (`bookready.php` requires `vendor/autoload.php`).

### 3. Build front-end assets

```bash
npm install
npm run build
```

This produces:

- `assets/admin/js/bookready-admin.js` — admin SPA (hash routing)
- `assets/public/js/bookready-booking.js` — booking wizard and selector widgets
- `assets/public/css/bookready-booking.css` — public styles (committed or maintained separately)

Development with HMR:

```bash
npm run dev:admin    # port 5173
npm run dev:public   # port 5174
```

### 4. Create distribution zip (optional)

```bash
npm run package
```

Outputs `bookready-v1.0.0.zip` in the plugin root (excludes `node_modules/`, `src/`, `src-public/`, `vendor/`, `.git/`, `composer.lock`, `*.sh`). Run `composer install` and `npm run build` before packaging.

## Per-child-site setup

1. **Assign capability** — Give trusted users the `bookready_admin` capability (via a role editor or custom code) on each subsite where they manage bookings.
2. **Connect Stripe** — Open the admin UI page (`[bookready_admin]`), go to **Payments**, connect Stripe Connect and save webhook settings. Webhook endpoint:  
   `https://yoursite.example/wp-json/bookready/v1/stripe/webhook`
3. **Enable payment modes** — In **Settings**, enable `online`, `deposit`, and/or `offline` as needed.
4. **Create pages with shortcodes** (see below). Example:
   - `/book/` — `[bookready_booking]`
   - `/services/` — `[bookready_service_selector]`
   - `/book-admin/` — `[bookready_admin]` (restrict page to logged-in staff)

## Shortcode reference

| Shortcode | Mount element | Attributes | Notes |
|-----------|---------------|------------|-------|
| `[bookready_admin]` | `#bookready-admin-root` | — | Requires logged-in user with `bookready_admin`. Full admin SPA. |
| `[bookready_booking]` | `#bookready-booking-root` | `service_id` (optional) | 7-step booking wizard. Pre-selects service when set. URL params `service_id`, `staff_id`, `bookready_service` also supported. |
| `[bookready_service_selector]` | `#bookready-service-selector` | `category` (optional) | Grid of services; optional category filter. Links to booking flow. |
| `[bookready_staff_selector]` | `#bookready-staff-selector` | `service_id` (**required**) | Staff cards for a service. Shows error if `service_id` is missing. |

**Examples**

```
[bookready_booking service_id="12"]
[bookready_service_selector category="hair"]
[bookready_staff_selector service_id="12"]
[bookready_admin]
```

## REST API reference

Base URL: `/wp-json/bookready/v1/`

Send `X-WP-Nonce: {nonce}` on mutating requests. The nonce is exposed as `BookReadyAdmin.nonce` (admin) or `BookReadyPublic.nonce` (public) via `wp_localize_script`.

### Auth legend

| Auth | Meaning |
|------|---------|
| **Public** | No auth required (read-only) |
| **Public + nonce** | Valid `wp_rest` nonce required |
| **Admin** | `wp_rest` nonce **and** `bookready_admin` capability |

### Endpoints

| Method | Route | Auth |
|--------|-------|------|
| GET | `/services` | Public (`?category=` optional) |
| POST | `/services` | Admin |
| GET | `/services/{id}` | Public |
| PUT/PATCH | `/services/{id}` | Admin |
| DELETE | `/services/{id}` | Admin |
| GET | `/services/{id}/staff` | Public |
| POST | `/services/{id}/staff` | Admin |
| GET | `/staff` | Public |
| POST | `/staff` | Admin |
| GET | `/staff/{id}` | Public |
| PUT/PATCH | `/staff/{id}` | Admin |
| DELETE | `/staff/{id}` | Admin |
| POST | `/staff/{id}/services` | Admin |
| GET | `/staff/{id}/availability` | Public |
| POST | `/staff/{id}/availability` | Admin |
| GET | `/staff/{id}/blocked-dates` | Public |
| POST | `/staff/{id}/blocked-dates` | Admin |
| DELETE | `/staff/{id}/blocked-dates/{block_id}` | Admin |
| GET | `/availability?service_id=&staff_id=&date=` | Public |
| GET | `/bookings` | Admin |
| POST | `/bookings` | Public + nonce |
| GET | `/bookings/{id}` | Admin |
| PUT/PATCH | `/bookings/{id}/status` | Admin |
| POST | `/bookings/{id}/cancel` | Public + nonce |
| POST | `/bookings/{id}/refund` | Admin |
| GET | `/coupons` | Admin |
| POST | `/coupons` | Admin |
| POST | `/coupons/validate` | Public + nonce |
| PUT/PATCH | `/coupons/{id}` | Admin |
| DELETE | `/coupons/{id}` | Admin |
| GET | `/settings` | Admin |
| PUT/PATCH | `/settings` | Admin |
| GET | `/settings/notifications` | Admin |
| GET | `/settings/notification/{event}` | Admin |
| PUT/PATCH | `/settings/notification/{event}` | Admin |
| GET | `/dashboard/stats` | Admin |
| GET | `/public/config` | Public |
| POST | `/stripe/webhook` | Public (Stripe signature verified in handler) |
| POST | `/stripe/connect` | Admin |
| GET | `/stripe/callback` | Public (OAuth return) |
| GET | `/stripe/settings` | Admin |
| POST | `/stripe/settings` | Admin |

**Notification events** (`{event}`): `new_booking_pending`, `booking_confirmed`, `booking_cancelled`, `appointment_reminder`, `booking_completed`, `refund_issued`, `payment_received`.

## Email template variables

Use these placeholders in notification subject and HTML body (configured under **Notifications** in the admin UI):

| Variable | Description |
|----------|-------------|
| `{customer_name}` | Customer full name |
| `{service_name}` | Booked service name |
| `{staff_name}` | Assigned staff member |
| `{booking_date}` | Appointment date |
| `{booking_time}` | Appointment time |
| `{booking_id}` | Booking reference ID |
| `{amount_paid}` | Amount paid so far |
| `{amount_due}` | Remaining balance |
| `{business_name}` | Site business name from settings |
| `{cancel_link}` | Signed cancellation URL |

## Troubleshooting

### Database tables not created

- Confirm the plugin is **network activated** on a multisite install.
- Visit the subsite front end or run provisioning: new sites trigger `BRA_Multisite::provision_site()`.
- Check that `wpdb` can create tables (`{prefix}br_{blog_id}_*`).

### Stripe webhook failures

- In Stripe Dashboard, set the webhook URL to:  
  `https://{subsite-domain}/wp-json/bookready/v1/stripe/webhook`
- Use the signing secret from Stripe in **Payments** settings after connecting.
- Ensure `composer install` completed so `stripe/stripe-php` is available.
- Check server error logs for signature verification or PHP exceptions.

### REST API returns 403 / CORS errors

- Public write endpoints require the WordPress REST nonce (`X-WP-Nonce`). Load a page that enqueues BookReady scripts so `BookReadyPublic.nonce` is set.
- Admin endpoints also require the `bookready_admin` capability.
- For cross-origin requests, WordPress must allow the origin; prefer same-site requests from pages hosting the shortcodes.
- If cached pages serve stale nonces, exclude booking/admin pages from full-page cache or use shorter cache TTL.

### Admin or booking UI is blank

- Run `npm run build` so bundled JS exists under `assets/`.
- Check browser console for 404s on `bookready-admin.js` or `bookready-booking.js`.
- For admin shortcode, confirm the user has `bookready_admin`.

### Composer / vendor missing

If you see an admin notice about Composer dependencies:

```bash
cd wp-content/plugins/bookready
composer install --no-dev
```

## License

GPL-2.0+
