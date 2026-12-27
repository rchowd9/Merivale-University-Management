# Merivale-University-Management

## Local database setup

Start **MySQL** from the XAMPP Control Panel before opening the application. By default,
the app connects to `127.0.0.1:3306` using database `merivale` and the XAMPP `root`
account with no password. Create the `merivale` database and import `schema.sql` if
you have not already done so.

For a non-default setup, configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and
`DB_PASSWORD` in the PHP process environment. The app returns a database-unavailable
page if it cannot connect; the detailed connection error is written to the PHP error log.