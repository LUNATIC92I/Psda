-- A module can belong to several formations: its teaching unit is therefore chosen per formation.
-- modules.unit_id is kept (nothing is deleted) but is no longer used by the application.

ALTER TABLE course_modules
  ADD unit_id INT UNSIGNED NULL AFTER is_mandatory,
  ADD CONSTRAINT fk_cm_unit FOREIGN KEY (unit_id) REFERENCES teaching_units(id) ON DELETE SET NULL;

-- Existing choices are carried over where the unit belongs to the same formation.
UPDATE course_modules cm
  JOIN modules m ON m.id = cm.module_id
  JOIN teaching_units u ON u.id = m.unit_id AND u.course_id = cm.course_id
  SET cm.unit_id = m.unit_id
  WHERE cm.unit_id IS NULL;
