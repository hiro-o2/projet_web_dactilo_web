# Typeflow Minimal

Petit jeu de dactylographie en PHP, MariaDB et JavaScript. Le choix du niveau recharge la page. PHP sélectionne le texte, JavaScript chronomètre la copie et un formulaire POST enregistre le score des membres.

## Installation

Le site utilise PHP 8.1 ou plus récent avec PDO MySQL et mbstring, ainsi que MariaDB ou MySQL. Pour une installation neuve, importer `database.sql`. Sur le VPS, la base et sa configuration existent déjà.

`config/database.php` lit `/etc/typeflow/database.php`, un fichier privé qui renvoie un tableau avec les clés `dsn`, `user` et `password`. Le DSN utilise `charset=utf8mb4`.

En local, importe `database.sql` dans ton serveur MySQL ou MariaDB, puis indique le chemin absolu de ta configuration privée, située hors du projet.

```sh
TYPEFLOW_DB_CONFIG=/chemin/prive/database.php php -S 127.0.0.1:8000
```

Consulter [REVISION.md](REVISION.md) pour le détail du code.
