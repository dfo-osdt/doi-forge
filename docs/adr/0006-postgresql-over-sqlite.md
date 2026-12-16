# PostgreSQL over SQLite

PostgreSQL 18 is the database engine. DOI Forge runs Horizon queue workers alongside web requests, and SQLite's file-level write lock makes them contend (a background URL verification job and an autosave request will collide); PostgreSQL handles concurrent writers cleanly. It also provides JSON operators for querying `form_data`, full-text search if needed later, and production parity that avoids bugs masked by SQLite's permissive type coercion and case-insensitive `LIKE`. Spatie Laravel Backup dumps PostgreSQL natively, so operational complexity is equivalent.
