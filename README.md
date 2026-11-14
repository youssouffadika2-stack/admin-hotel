# admin_hotel — administration générale HOTELPRO (PHP natif)

Variables d'environnement (Coolify) :

| Variable | Rôle |
|---|---|
| `DB_HOST`, `DB_USER`, `DB_PASS` | accès MySQL (même serveur que gestion-hotel) |
| `DB_NAME` | base de l'administration (défaut `hotels`) — à créer avec `database/schema.sql` |
| `GESTION_DB` | base de l'espace de gestion (défaut `laravel_hotel`) |
| `GESTION_BASE_URL` | adresse publique de gestion-hotel, ex. `https://gestion.mondomaine.com` |
| `BRIDGE_SECRET` | même valeur que `BRIDGE_SECRET` de gestion-hotel |

Compte initial : voir `database/schema.sql` (mot de passe à changer immédiatement).
Le dossier `uploads/` doit être un volume persistant.
