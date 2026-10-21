-- fix_composition_notes_comments.sql
-- Corrects the column comments on compositions.comments / performance_notes.
-- Metadata only: no data or column types change. MODIFY must restate the full
-- column definition, so these match setup/allanaCrusis-core.sql.
ALTER TABLE `compositions`
  MODIFY `comments` varchar(4096) DEFAULT NULL COMMENT 'Private library comments about the piece (not printed)',
  MODIFY `performance_notes` varchar(4096) DEFAULT NULL COMMENT 'Performance (liner) notes printed in concert programs';
