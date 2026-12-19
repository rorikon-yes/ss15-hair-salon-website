# SS15 Hair Salon — RAD PHP Project

This version separates the original one-page HTML site into multiple PHP files, closer to a RAD/XAMPP project structure.

## File Structure

```text
ss15_rad_project/
├── index.php                 # Home page + appointment form
├── about.php                 # About page
├── services.php              # Services/pricing page
├── gallery.php               # Gallery + lightbox preview
├── contact.php               # Contact/location page
├── submit_appointment.php    # Saves appointment form to MySQL
├── admin_dashboard.php       # View/search/update/delete appointment records
├── admin_update_status.php   # Updates appointment status
├── admin_delete_appointment.php # Deletes appointment records
├── analytics.php             # Simple appointment statistics
├── database.sql              # Database/table creation query
├── includes/
│   ├── header.php            # Shared navbar/head
│   ├── footer.php            # Shared JS/footer closing tags
│   └── db_connect.php        # MySQL connection
├── css/
│   └── style.css
└── js/
    └── main.js
```

## XAMPP Setup

1. Copy `ss15_rad_project` into:

```text
C:/xampp/htdocs/
```

2. Start **Apache** and **MySQL** in XAMPP.

3. Open phpMyAdmin:

```text
http://localhost/phpmyadmin/
```

4. Import or run `database.sql`.

5. Open the website:

```text
http://localhost/ss15_rad_project/
```

6. View submitted appointments:

```text
http://localhost/ss15_rad_project/admin_dashboard.php
```

## Database Connection

XAMPP default is used in `includes/db_connect.php`:

```php
$username = 'root';
$password = '';
```

If your MySQL root user has a password, update it there.

## Loyalty Points

`includes/service_catalog.php` is the single source of truth for service keys, displayed prices, durations and loyalty points. Points are calculated as **1 point per RM10** using the first/minimum price in each displayed range (for example, Rebonding `RM168 – RM198++` uses `RM168` and earns `16` points). This is floor division, not a modulo remainder.

When an appointment is booked, `submit_appointment.php` stores `service_price_min` and `loyalty_points_eligible` in `appointments`. When an admin changes its status to **Completed**, `admin_update_status.php` credits `customers.loyalty_points`, writes an `earn` row to `loyalty_transactions`, and marks `appointments.loyalty_points_awarded` plus `loyalty_points_credited`. Reopening/cancelling/deleting a completed appointment reverses those points; re-completing restores the original award without creating a second earn entry. The customer profile shows the balance, per-appointment points, and the loyalty ledger.

For an existing database with appointments already marked Completed, run `php migrate_loyalty_points.php` once (or log in as admin and open `migrate_loyalty_points.php` in the browser). The migration is idempotent. New installations using `database.sql` already include the loyalty columns.

## Promotions, appointment requests and rewards

- Administrators can open **Manage Promotions** from the dashboard to add or edit an offer, upload a JPEG/PNG/WebP poster (up to 5 MB), set optional start and expiry dates, or deactivate it. Existing local poster offers are imported into the database once. Keep the `images/promotion_uploads` folder when updating an existing installation.
- Use **Mark as promotion** on an appointment before completing it to prevent future loyalty points for that appointment. Marking an already-completed appointment does not reverse points already awarded.
- Customers can open **My Appointments & Requests** from their profile to see appointments and request cancellation or rescheduling at least 24 hours before their existing appointment. A request does not change a booking until an admin approves it in **Change Requests**. The rescheduling form offers future dates and available half-hour start times between 11:00 AM and 8:00 PM Malaysia time, allowing the service to finish before closing. Requested times are checked again at submission and approval for exact-start-time conflicts; service-duration overlaps are not checked. Customers can see the latest decision on the appointments page; no request-decision notification is sent.
- Cancelling a reward appointment returns its redeemed points once. A refunded reward booking cannot be reopened; the customer must make a new reward booking. Existing cancelled rewards are not automatically refunded in bulk. To refund one, update its status to Cancelled again in the dashboard. Cancel a reward booking before deleting it.
- The profile displays progress towards the next reward threshold. The dashboard displays today's schedule, upcoming appointments and quick pending filters.

### Upgrading an existing installation

Back up the database and existing poster uploads before replacing project files. Do not import `database.sql` over a live database. On first application access, `includes/db_connect.php` adds the new columns and request table, permits optional promotion dates, and imports the two original posters once. The database user must have CREATE and ALTER permissions for this migration. The website and email sender should be tested in the target XAMPP environment after upgrading.

## Customer password recovery

- On the customer login page, **Forgot password?** sends an email verification link if the email belongs to a registered account. The response does not disclose whether an account exists. Reset requests are limited to three per account per 15 minutes. Verification links expire after one hour and must be confirmed; opening a link alone does not reset the password.
- After confirmation, a randomly generated temporary password is emailed. It expires after one hour. The customer must change it after signing in. Signed-in customers can also change their password using **Change Password** on their profile. Changing or resetting a password invalidates other customer sessions.
- New passwords must be 8–72 characters. Reset tokens and passwords are stored as hashes, not plaintext. If sending the temporary password fails, the old password remains unchanged and the customer may retry the confirmation link while it is valid.
- Set `APP_BASE_URL` in `includes/mail_config.php` to the real website URL, use HTTPS in production, and configure working SMTP. The setting is currently for localhost and must be adjusted for a deployed site. Never commit or publicly share SMTP credentials. Existing sessions created before this upgrade may need to sign in again.
