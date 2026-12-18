# FansAPI engineering exercise

## Decisions

### Database: SQLite

I chose SQLite so you can run this project with no database setup: the whole database is one file.

The trade-off is that SQLite lets only one worker write at a time, where MySQL lets many write together. That is enough for the small local workload of this exercise. In production I would use MySQL.
