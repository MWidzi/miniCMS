# miniCMS
a miniature content management system made in PHP

## Features:
adding, removing and editing records in a table displayed on the site that's saved in a sqlite database.
The table is drawn up dynamically. The website highlights the not null fields when adding or editing, as well as validates the data before it tries to add anything.

## Setup:
### On Windows:
Downlad xampp and copy the files into the htdocs folder, then run xampp. The program will be on localhost 

### On Linux: 
Download the **php** and **php-sqlite** packages from your distros' package manager. 

Make sure that 
```ini
extension=pdo_sqlite
extension=sqlite3
```
are uncommented inside /etc/php/php.ini (path for most distros, probably somwhere else on something like nixOS).

Navigate to the root folder of the directory and run 
```sh
php -S 0.0.0.0:8000
```

the program will be available on http://localhost:8000/
