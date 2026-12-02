# CLAUDE.md

## UI design

- Before building or redesigning an admin page, read `docs/design/compact-admin-ui.md` and follow it. The Admissions Applications page is the working example.
- For the table on a list page, also read `docs/design/compact-tables.md`. The Income & Expense pages (incomes, expenses, categories, shareholders) are its working examples.

## Building CSS/JS

- The app runs in Docker (Sail). Build front-end assets inside the container with `docker exec -u sail school-laravel.test-1 sh -c 'cd /var/www/html && npm run build'`. If you build on the host, Vite recreates `public/build` and the container can keep serving the old files or none at all. To check, `curl -s http://school.local/build/manifest.json` should name the same `admin-*.css` as the local `public/build/manifest.json`.
- After editing Blade views, clear compiled views inside the container: `docker exec -u sail school-laravel.test-1 sh -c 'cd /var/www/html && php artisan view:clear'`. The container doesn't always see the new file times, so it can keep serving the old compiled view. Running `view:cache`/`view:clear` on the host does not affect the container.
- Docker Desktop's file sharing can keep showing the container an old copy of a file you just edited. Tools that swap in a new file (`sed -i`, sometimes the Edit/Write tools) cause it. After editing PHP or Blade files, compare `md5sum < <file>` on the host with `docker exec school-laravel.test-1 sh -c 'md5sum < /var/www/html/<file>'`. If they differ, rewrite the file in place (`cp <file> /tmp/x && cat /tmp/x > <file>`), then clear views in the container.

## Tests

- The full suite runs out of memory under `php artisan test` (the PDF tests need more than 128 MB, and `artisan test` starts PHPUnit in a new process that ignores `-d`). Run it with `php -d memory_limit=1G vendor/bin/phpunit`. `php artisan test --filter=…` is fine for a subset.

## Large files

- Never read `app/Http/Controllers/AdmissionController.php` whole (about 960 lines). Search it with Grep, or read only the line range you need.
