BEGIN;

DELETE FROM dtb_block_position
WHERE (:blockId GLOB '[0-9]*' AND :blockId NOT GLOB '*[^0-9]*')
  AND block_id = CAST(:blockId AS INTEGER);

DELETE FROM dtb_block
WHERE (:blockId GLOB '[0-9]*' AND :blockId NOT GLOB '*[^0-9]*')
  AND id = CAST(:blockId AS INTEGER);

COMMIT;
