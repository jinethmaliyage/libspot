# LibSpot

**Find your seat before you arrive.**

LibSpot is a web app for a campus library. Students book a study seat on a 3D map of the library and reserve books online. Librarians mark attendance, run the reservations desk and see reports.

![Booking a seat on the 3D library map](docs/screenshots/seat-map.png)

## The problem

Students walk to the library and find no free seat. Some seats are booked but nobody comes. Librarians have no numbers to show when the library is busy.

LibSpot solves this with live seat booking, a fair no-show rule and simple reports.

## What it does

**Students**

- See free and taken seats on a 3D floor map for any date and time
- Book a seat for up to 3 hours a day, up to 7 days ahead
- Search the book catalogue and reserve a book for 48 hours
- See upcoming bookings as tickets, and cancel them in time

**Librarians**

- See who is sitting where on a live map
- Mark students as attended or no-show
- Hand out and take back reserved books
- Manage books, zones and seats
- Read reports on attendance, busiest hours, zone use and popular books

## Screenshots

| Student dashboard | Admin dashboard |
| --- | --- |
| ![Student dashboard](docs/screenshots/student-dashboard.png) | ![Admin dashboard](docs/screenshots/admin-dashboard.png) |

| Book catalogue | Reports |
| --- | --- |
| ![Book catalogue](docs/screenshots/books.png) | ![Reports](docs/screenshots/reports.png) |

All names and numbers in the screenshots are demo data.

## Business rules

| Rule | Value |
| --- | --- |
| Opening hours | 8 AM to 8 PM |
| Longest booking time per student | 3 hours a day |
| Book ahead | Up to 7 days |
| Cancel a booking | Until 30 minutes before the start |
| Missed bookings | After 3, seat booking is paused for 7 days |
| Reserved books | Held for 48 hours |
| Active book reservations | Up to 3 for each student |

All of these values are in one file, `config/libspot.php`. Change a number there and the whole app follows it.

## How it is built

- **Laravel 12** and **PHP 8.2**, with Blade views
- **MySQL** or SQLite database
- **Tailwind CSS**, **Alpine.js** and **Vite**
- **PHPUnit** for tests

Some choices worth knowing about:

- **Two roles, one login.** Middleware checks the role, so a student can never open a librarian page.
- **No double bookings.** Bookings run inside a database transaction with row locking, so two students can't get the same seat at the same time.
- **Rules live in service classes.** Controllers stay small, and the booking rules are easy to test.

## Run it on your computer

You need PHP 8.2 or newer, Composer and Node.js.

```bash
git clone https://github.com/jinethmaliyage/libspot.git
cd libspot

composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=DemoDataSeeder

npm run build
php artisan serve
```

If `migrate` asks to create the SQLite database file, answer **yes**. To use MySQL, change the `DB_` lines in `.env` before you run `migrate`.

Then open `http://127.0.0.1:8000` and log in with a demo account.

| Role | Email | Password |
| --- | --- | --- |
| Student | `student@libspot.test` | `password` |
| Librarian | `librarian@libspot.test` | `password` |

These accounts are only for trying the app on your own computer.

## Tests

```bash
php artisan test
```

There are 60 automated tests. They cover login, access for each role, and the booking, attendance and reservation rules, such as double bookings, late cancellations and blocked students.
