-- À exécuter une seule fois sur la base de l'administration (hotels), si la colonne n'existe pas encore.
-- Dernier mot de passe donné à l'hôtel, consultable par l'administrateur (page « Accès »).
ALTER TABLE hotels ADD COLUMN acces_mdp VARCHAR(100) DEFAULT NULL;
