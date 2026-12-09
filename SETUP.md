# Digital Profile Card - XAMPP

1. Ilagay ang `project` folder sa `C:\xampp\htdocs\`.
2. Buksan ang XAMPP Control Panel at i-start ang Apache at MySQL.
3. Buksan ang phpMyAdmin sa `http://localhost/phpmyadmin`.
4. I-import ang `schema.sql`.
5. Kung iba ang MySQL password mo, baguhin ang `DB_PASS` sa `config.php`.
6. Buksan ang `http://localhost/project/index.php`.

Gamitin ang `slug` bilang unique URL identifier, hal. `chris`. Ang public profile ay nasa:
`http://localhost/project/profile.php?u=chris`
