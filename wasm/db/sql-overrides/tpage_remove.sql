BEGIN;

DELETE FROM dtb_page_layout
WHERE (:pageId GLOB '[0-9]*' AND :pageId NOT GLOB '*[^0-9]*')
  AND page_id = CAST(:pageId AS INTEGER);

DELETE FROM dtb_page
WHERE (:pageId GLOB '[0-9]*' AND :pageId NOT GLOB '*[^0-9]*')
  AND id = CAST(:pageId AS INTEGER);

COMMIT;
