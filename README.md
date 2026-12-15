# ReadEasy

A browser-based reading and notes app built with PHP, MySQL, HTML, CSS and JavaScript. It supports college students and independent readers; an account does not require a student email or a dyslexia diagnosis.

## Start locally

1. Start MySQL in the XAMPP Control Panel.
2. Import `database/schema.sql` through phpMyAdmin.
3. Double-click `Open-ReadEasy.bat`. It starts PHP and opens the account page at `http://127.0.0.1:8766/app.php`.
4. Register an account, then save notes under any folder or module name.

The local XAMPP defaults use MySQL user `root` with a blank password. If your MySQL setup differs, create `config.local.php` from `config.local.example.php` and enter your local database values.

## Features

- Register and sign in with password hashing
- Save lecture notes and extracted text from PDF or TXT files
- Organize notes into named folders or course modules
- Reopen, edit and delete saved notes
- Adjustable reader text size, spacing and color, focus highlighting and browser read aloud
- PDF text is extracted in the browser with PDF.js loaded from cdnjs, so internet access is needed when opening a PDF; scanned image-only PDFs need OCR and are not extracted by this version

Notes are private to the signed-in account. The database stores the extracted text and original filename, not the uploaded PDF file.

## Technology stack

- PHP 8.2+ with PDO for server-side account and note handling
- MySQL or MariaDB for account data and saved notes
- HTML, CSS, and vanilla JavaScript for the reading interface
- PDF.js for PDF text extraction and the browser Speech Synthesis API for read aloud
## Publish the app

The public source belongs in a GitHub repository. GitHub Pages cannot run this app's PHP or MySQL features, so use a separate PHP/MySQL web host for the live demo.

1. Create a PHP 8.2+ hosting account with MySQL and HTTPS, then create a database in its control panel.
2. Open the new database in phpMyAdmin and import `database/schema-hosted.sql`. This hosted schema creates tables inside the database you selected.
3. Upload the application files directly into the site's web root (`htdocs` on InfinityFree). Do not put them in a nested `ReadEasy` folder. Keep the `.htaccess` files in place.
4. Create `config.local.php` in the site root by copying `config.local.example.php`, then enter the host, database name, username, and password shown in the hosting panel. Use the exact database hostname from the panel, not `localhost`.
5. Open the public site URL and test registration, sign-in, saving, reopening, and deleting notes.

`config.local.php`, `.env` files, and PHP session files are excluded from Git by `.gitignore`. Never upload real user notes for a competition demo; use a test account and sample content.
