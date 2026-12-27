<?php

/*
| LibSpot business rules.
| Change a number here and the whole app follows it.
*/

return [

    // ---------- Seats ----------

    // Library opening hours (24-hour clock)
    'open_hour' => 8,   // 8 AM
    'close_hour' => 20, // 8 PM

    // Longest a student can book in one day (hours)
    'max_hours_per_day' => 3,

    // A booking can be cancelled only this many minutes before it starts
    'cancel_before_minutes' => 30,

    // How many days ahead a student can book
    'book_days_ahead' => 7,

    // No-shows. After this many, the student is blocked...
    'no_show_limit' => 3,

    // ...for this many days
    'no_show_block_days' => 7,

    // ---------- Books ----------

    // How long a reserved book is held before it expires (hours)
    'reservation_hold_hours' => 48,

    // Most reservations a student can hold at the same time
    'max_active_reservations' => 3,

    // ---------- Librarian login ----------

    // Password for the librarian account. Set a private one when the app is online.
    'librarian_password' => env('LIBRARIAN_PASSWORD'),

];