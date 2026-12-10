-- À exécuter une seule fois sur la base de l'administration (hotels).
-- Identifiant de connexion des hôtels : une lettre et 4 chiffres (A0001 … Z9999).
-- Il remplace code_hotel et cle_hotel : si ces colonnes existent, elles ne sont plus utilisées.
ALTER TABLE hotels
  ADD COLUMN identifiant CHAR(5) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  ADD UNIQUE KEY uq_hotels_identifiant (identifiant);

-- Hôtels existants : numérotés dans leur ordre d'inscription.
UPDATE hotels h
JOIN (SELECT id, ROW_NUMBER() OVER (ORDER BY id) AS rang FROM hotels) n ON n.id = h.id
SET h.identifiant = CONCAT(CHAR(65 + FLOOR((n.rang - 1) / 9999) USING ascii), LPAD(MOD(n.rang - 1, 9999) + 1, 4, '0'));

-- Mémorise le dernier identifiant attribué (jamais réutilisé, même après suppression d'un hôtel).
INSERT INTO parametres (cle, valeur)
SELECT 'dernier_identifiant', MAX(identifiant) FROM hotels HAVING MAX(identifiant) IS NOT NULL
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);
