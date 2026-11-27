-- Limpieza: usuarios con el mismo email, sin telefono, cuando existe otro con telefono.
-- Tambien elimina sus client_plates y reasigna citas al usuario que se conserva.
--
-- Ejecutar en phpMyAdmin (base lavacarcronos).
-- 1) Revisa los SELECT de vista previa.
-- 2) Si esta bien, ejecuta el bloque "EJECUTAR LIMPIEZA".

USE lavacarcronos;

SET @role_cliente = (SELECT id FROM roles WHERE name = 'cliente' LIMIT 1);

-- ---------------------------------------------------------------------------
-- VISTA PREVIA: duplicados por email (solo clientes)
-- ---------------------------------------------------------------------------
SELECT
    LOWER(TRIM(u.email)) AS email_dup,
    u.id,
    u.full_name,
    u.email,
    u.phone,
    CASE
        WHEN u.phone IS NOT NULL AND TRIM(u.phone) <> '' THEN 'CONSERVAR'
        ELSE 'ELIMINAR'
    END AS accion
FROM users u
WHERE u.role_id = @role_cliente
  AND u.email IS NOT NULL
  AND TRIM(u.email) <> ''
  AND LOWER(TRIM(u.email)) IN (
      SELECT email_key
      FROM (
          SELECT LOWER(TRIM(email)) AS email_key
          FROM users
          WHERE role_id = @role_cliente
            AND email IS NOT NULL
            AND TRIM(email) <> ''
          GROUP BY LOWER(TRIM(email))
          HAVING COUNT(*) > 1
      ) t
  )
ORDER BY email_dup, accion, u.id;

-- Filas que se borrarian (sin telefono y hay otro del mismo email con telefono)
SELECT
    u.id AS user_id,
    u.full_name,
    u.email,
    u.phone,
    k.keeper_id AS conservar_user_id,
  (SELECT uk.full_name FROM users uk WHERE uk.id = k.keeper_id) AS conservar_nombre,
  (SELECT uk.phone FROM users uk WHERE uk.id = k.keeper_id) AS conservar_phone,
    (SELECT COUNT(*) FROM client_plates cp WHERE cp.client_id = u.id) AS placas_a_borrar,
    (SELECT COUNT(*) FROM appointments a WHERE a.client_id = u.id) AS citas_a_reasignar
FROM users u
INNER JOIN (
    SELECT
        LOWER(TRIM(email)) AS email_key,
        MIN(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN id END) AS keeper_id
    FROM users
    WHERE role_id = @role_cliente
      AND email IS NOT NULL
      AND TRIM(email) <> ''
    GROUP BY LOWER(TRIM(email))
    HAVING COUNT(*) > 1
       AND MIN(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN id END) IS NOT NULL
) k ON LOWER(TRIM(u.email)) = k.email_key
WHERE u.role_id = @role_cliente
  AND (u.phone IS NULL OR TRIM(IFNULL(u.phone, '')) = '')
  AND u.id <> k.keeper_id;

-- ---------------------------------------------------------------------------
-- EJECUTAR LIMPIEZA (descomenta o ejecuta este bloque despues de revisar)
-- ---------------------------------------------------------------------------
/*
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS tmp_users_dup_delete;
CREATE TEMPORARY TABLE tmp_users_dup_delete (
    user_id INT NOT NULL PRIMARY KEY,
    keeper_id INT NOT NULL
);

INSERT INTO tmp_users_dup_delete (user_id, keeper_id)
SELECT u.id, k.keeper_id
FROM users u
INNER JOIN (
    SELECT
        LOWER(TRIM(email)) AS email_key,
        MIN(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN id END) AS keeper_id
    FROM users
    WHERE role_id = @role_cliente
      AND email IS NOT NULL
      AND TRIM(email) <> ''
    GROUP BY LOWER(TRIM(email))
    HAVING COUNT(*) > 1
       AND MIN(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN id END) IS NOT NULL
) k ON LOWER(TRIM(u.email)) = k.email_key
WHERE u.role_id = @role_cliente
  AND (u.phone IS NULL OR TRIM(IFNULL(u.phone, '')) = '')
  AND u.id <> k.keeper_id;

-- Citas del duplicado -> usuario con telefono
UPDATE appointments a
INNER JOIN tmp_users_dup_delete d ON a.client_id = d.user_id
SET a.client_id = d.keeper_id;

-- Quitar referencia a placas que se van a borrar
UPDATE appointments a
INNER JOIN client_plates cp ON cp.id = a.plate_id
INNER JOIN tmp_users_dup_delete d ON cp.client_id = d.user_id
SET a.plate_id = NULL;

-- Placas del duplicado
DELETE cp
FROM client_plates cp
INNER JOIN tmp_users_dup_delete d ON cp.client_id = d.user_id;

-- Usuario duplicado sin telefono
DELETE u
FROM users u
INNER JOIN tmp_users_dup_delete d ON u.id = d.user_id;

SELECT ROW_COUNT() AS usuarios_eliminados;

COMMIT;
*/
