-- =============================================================================
-- OPTIONAL migration: database-level referential integrity
-- -----------------------------------------------------------------------------
-- The supplied schema (converted from Access) defines no foreign keys. The PHP
-- application already enforces these relationships itself (it refuses to delete
-- persons with contracts, contracts with subcontracts and lookup values in use,
-- and deletes dependent workflow/detail/batch/attachment rows in a transaction).
-- The application works with or without this migration.
--
-- Running it adds the same rules inside MySQL, protecting the data from changes
-- made outside the application. No table or column is renamed or removed.
--
-- 1. Run the CHECK queries first. Every query must return 0 rows; fix or delete
--    orphaned legacy rows before continuing, otherwise ALTER TABLE will fail.
-- 2. Back up the database.
-- 3. Run the ALTER TABLE statements.
-- =============================================================================

-- ---------- CHECK: orphaned references (each must return no rows) ----------
SELECT c.pco_id, c.pco_per_id FROM tb_contract_person c LEFT JOIN tb_person p ON p.per_id = c.pco_per_id WHERE c.pco_per_id IS NOT NULL AND p.per_id IS NULL;
SELECT c.pco_id, c.pco_pco_id FROM tb_contract_person c LEFT JOIN tb_contract_person p ON p.pco_id = c.pco_pco_id WHERE c.pco_pco_id IS NOT NULL AND p.pco_id IS NULL;
SELECT c.pco_id FROM tb_contract_person c LEFT JOIN code_institution l ON l.code = c.pco_code_institution WHERE c.pco_code_institution IS NOT NULL AND l.code IS NULL;
SELECT c.pco_id FROM tb_contract_person c LEFT JOIN code_contracttype l ON l.code = c.pco_code_contracttype WHERE c.pco_code_contracttype IS NOT NULL AND l.code IS NULL;
SELECT c.pco_id FROM tb_contract_person c LEFT JOIN code_fonction l ON l.code = c.pco_code_fonction WHERE c.pco_code_fonction IS NOT NULL AND l.code IS NULL;
SELECT d.cde_id FROM tb_contract_details d LEFT JOIN tb_contract_person c ON c.pco_id = d.cde_pco_id WHERE d.cde_pco_id IS NOT NULL AND c.pco_id IS NULL;
SELECT d.cde_id FROM tb_contract_details d LEFT JOIN code_details l ON l.code = d.cde_code_details WHERE d.cde_code_details IS NOT NULL AND l.code IS NULL;
SELECT w.cwo_id FROM tb_contrat_workflow w LEFT JOIN tb_contract_person c ON c.pco_id = w.cwo_pco_id WHERE w.cwo_pco_id IS NOT NULL AND c.pco_id IS NULL;
SELECT w.cwo_id FROM tb_contrat_workflow w LEFT JOIN code_institution l ON l.code = w.cwo_code_institution WHERE w.cwo_code_institution IS NOT NULL AND l.code IS NULL;
SELECT t.code FROM code_contracttype t LEFT JOIN code_auxiliere a ON a.code = t.code_auxiliaire WHERE t.code_auxiliaire IS NOT NULL AND a.code IS NULL;
SELECT b.bco_id FROM tb_batch_contracts b LEFT JOIN tb_batches x ON x.bat_id = b.bco_bat_id WHERE x.bat_id IS NULL;
SELECT b.bco_id FROM tb_batch_contracts b LEFT JOIN tb_contract_person c ON c.pco_id = b.bco_pco_id WHERE c.pco_id IS NULL;

-- ---------- APPLY ----------
ALTER TABLE `tb_contract_person`
  ADD CONSTRAINT `fk_pco_person`       FOREIGN KEY (`pco_per_id`)            REFERENCES `tb_person` (`per_id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pco_parent`       FOREIGN KEY (`pco_pco_id`)            REFERENCES `tb_contract_person` (`pco_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pco_institution`  FOREIGN KEY (`pco_code_institution`)  REFERENCES `code_institution` (`code`)     ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pco_contracttype` FOREIGN KEY (`pco_code_contracttype`) REFERENCES `code_contracttype` (`code`)    ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pco_fonction`     FOREIGN KEY (`pco_code_fonction`)     REFERENCES `code_fonction` (`code`)        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `tb_contract_details`
  ADD CONSTRAINT `fk_cde_contract` FOREIGN KEY (`cde_pco_id`)       REFERENCES `tb_contract_person` (`pco_id`) ON DELETE CASCADE  ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cde_code`     FOREIGN KEY (`cde_code_details`) REFERENCES `code_details` (`code`)        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `tb_contrat_workflow`
  ADD CONSTRAINT `fk_cwo_contract`    FOREIGN KEY (`cwo_pco_id`)           REFERENCES `tb_contract_person` (`pco_id`) ON DELETE CASCADE  ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cwo_institution` FOREIGN KEY (`cwo_code_institution`) REFERENCES `code_institution` (`code`)     ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `code_contracttype`
  ADD CONSTRAINT `fk_ct_auxiliaire` FOREIGN KEY (`code_auxiliaire`) REFERENCES `code_auxiliere` (`code`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `tb_batch_contracts`
  ADD CONSTRAINT `fk_bco_batch`    FOREIGN KEY (`bco_bat_id`) REFERENCES `tb_batches` (`bat_id`)          ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bco_contract` FOREIGN KEY (`bco_pco_id`) REFERENCES `tb_contract_person` (`pco_id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- tb_attachments is polymorphic (att_tablename + att_tablekey) and cannot have a foreign key;
-- the application removes attachment rows and files whenever their record is deleted.
