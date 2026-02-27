-- Add fixed subsector support for AIP projects
ALTER TABLE all_projects
    ADD COLUMN subsector VARCHAR(3) NOT NULL DEFAULT '000' AFTER aip_reference_code;

ALTER TABLE all_projects
    ADD KEY subsector (subsector);

-- Backfill existing projects to default subsector
UPDATE all_projects
SET subsector = '000'
WHERE subsector IS NULL OR subsector = '';

-- Upgrade legacy 4-part AIP reference codes into 5-part format:
-- FROM: SECTOR-PROGRAM-PROJECT-ACTIVITY
-- TO:   SECTOR-SUBSECTOR-PROGRAM-PROJECT-ACTIVITY
UPDATE all_projects
SET aip_reference_code = CONCAT(
    SUBSTRING_INDEX(aip_reference_code, '-', 1),
    '-000-',
    SUBSTRING_INDEX(aip_reference_code, '-', -3)
)
WHERE aip_reference_code REGEXP '^[0-9]{4}-[0-9]{3}-[0-9]{3}-[0-9]{3}$'
  AND aip_reference_code NOT LIKE '%-000-%';
