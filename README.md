# admin_hotel — administration générale HOTELPRO (PHP natif)

Variables d'environnement (Coolify) :

| Variable | Rôle |
|---|---|
| `DB_HOST`, `DB_USER`, `DB_PASS` | accès MySQL (même serveur que gestion-hotel) |
| `DB_NAME` | base de l'administration (défaut `hotel`, base unique) — tables de l'admin préfixées `vitrine_`, à créer avec `database/schema.sql` |
| `GESTION_DB` | base de l'espace de gestion (défaut : la même que `DB_NAME`) |
| `GESTION_BASE_URL` | adresse publique de gestion-hotel, ex. `https://gestion.mondomaine.com` |
| `BRIDGE_SECRET` | même valeur que `BRIDGE_SECRET` de gestion-hotel |

Compte initial : voir `database/schema.sql` (mot de passe à changer immédiatement).
Le dossier `uploads/` doit être un volume persistant.

Chaque hôtel reçoit à l'inscription un identifiant de connexion unique : une lettre et 4 chiffres (`A0001` … `Z9999`), calculé à partir du dernier attribué. Il se connecte à l'espace de gestion avec cet identifiant et son mot de passe ; le mot de passe provisoire doit être remplacé à la première connexion.

Pour une base existante, avant d'utiliser cette version :

1. exécutez une seule fois `database/migrations/20261128_add_hotel_login_identifier.sql` (MySQL 8 ou compatible) sur la base de l'administration ;
2. lancez `php artisan migrate` dans gestion-hotel.
