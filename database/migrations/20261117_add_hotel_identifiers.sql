-- Run once on existing installations, after confirming there are at most 100 hotels.
-- The two-digit code is unique, so more than 100 existing hotels cannot be migrated.
ALTER TABLE hotels
  ADD COLUMN code_hotel CHAR(2) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  ADD COLUMN cle_hotel CHAR(4) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL;

UPDATE hotels h
JOIN (
  SELECT id, ROW_NUMBER() OVER (ORDER BY id) AS rang
  FROM hotels
) identifiants ON identifiants.id = h.id
SET h.code_hotel = LPAD(identifiants.rang - 1, 2, '0'),
    h.cle_hotel = CONCAT(
      CHAR(65 + FLOOR((identifiants.rang - 1) / 999)),
      LPAD(MOD(identifiants.rang - 1, 999) + 1, 3, '0')
    );

ALTER TABLE hotels
  ADD UNIQUE KEY uq_hotels_code_hotel (code_hotel),
  ADD UNIQUE KEY uq_hotels_cle_hotel (cle_hotel);
