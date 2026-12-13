# Demo user activity

Run only the dedicated seeder (the default DatabaseSeeder is unchanged):

```powershell
php artisan migrate --path=database/migrations/2026_12_13_140000_add_demo_batch_to_users_table.php
php artisan db:seed --class=DemoUserActivitySeeder
```

This creates 75 `[DEMO]` traveler records, identified by `users.demo_batch = activity-chart-demo-v1` and reserved `@aeroconnect.invalid` addresses. Registrations span the last 30 calendar days and activity spans the last 7 days, with different daily engagement rates. Activity never precedes registration. No emails, sessions, login challenges, or usable passwords are generated. Password fields are empty, which the existing Laravel hash check rejects.

The seeder only inserts missing records. Repeating it on the same day adds no duplicates or updates. Running it on a later day can add missing activity for the same demo batch without changing registration dates or existing activity. Email collisions with records outside this batch abort the transaction. Existing users are never overwritten or deleted.

The administrator chart continues to aggregate `users` and `daily_user_activity` in the database. Demo activity can be displayed before the real tracking start date without fabricating activity for databases without demo data. A small badge identifies charts that include demo data. The chart remains restricted to administrators.
