-- Execute uma vez no MySQL antes de usar a lista de votos:
-- mariadb -u root_api -p bd_urnaeletronica2 < migracao_data_hora.sql

ALTER TABLE votos
    ADD COLUMN IF NOT EXISTS data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    AFTER chapa_id;

-- Votos antigos sem data: usa o momento da migração como referência
UPDATE votos SET data_hora = NOW() WHERE data_hora IS NULL;
