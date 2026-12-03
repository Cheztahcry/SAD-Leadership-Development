# Solwin Harvest Ministry Inc. — Church Member Information and Management System (prototype)

## Run (needs PHP 8+)
    cd church-system
    php -S localhost:8000
Buksan: http://localhost:8000  (o ilagay ang folder sa htdocs ng XAMPP/Laragon).
Ang folder na `data/` ay dapat writable. Auto-seed ng demo data sa unang takbo (data/*.json).

## Files
- index.php – Home: logo, building picture, clickable events calendar
- register.php – Surname, Firstname, Date of registration, Gender M/F
- attendance.php – Check-in; hindi mabibilang kung hindi registered
- admin-login.php – Admin login (DEMO: walang credentials na chine-check)
- admin.php – Recent enrollment, edit events, attendance checklist (grid calendar)
- includes/ – functions.php, header.php (vertical sidebar), footer.php
- assets/ – style.css, church-logo.png, church-building.svg (placeholder; palitan ng totoong litrato)

## Bago mag-live
Palitan ang JSON storage ng MySQL, lagyan ng tunay na admin login (password_verify), CSRF token, at HTTPS.
