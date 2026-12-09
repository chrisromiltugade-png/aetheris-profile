# InfinityFree Deployment

## 1. Upload

1. Open the InfinityFree File Manager or FTP.
2. Upload the app files directly inside `htdocs`.
3. Make sure `index.php`, `profile.php`, `config.php`, `.htaccess`, `assets`, and `uploads` are in `htdocs`.

## 2. Create the database

1. Open MySQL Databases in the InfinityFree control panel.
2. Create a database.
3. Open phpMyAdmin and import `schema.sql`.

## 3. Configure PHP

Edit `config.php` and replace:

- `DB_HOST` with the MySQL host
- `DB_NAME` with the MySQL database name
- `DB_USER` with the MySQL username
- `DB_PASS` with the MySQL password

Keep `BASE_URL` as:

`https://chrisprofile.infinityfreeapp.com`

## 4. HTTPS

The included `.htaccess` redirects HTTP to HTTPS. InfinityFree SSL must be activated for the selected domain in the control panel.
