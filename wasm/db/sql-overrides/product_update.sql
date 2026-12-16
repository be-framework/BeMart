BEGIN;

UPDATE
  dtb_product_class
SET
  price02 = CAST(json_extract(CAST(:product AS CHAR), '$.price02') AS INTEGER),
  stock = CAST(json_extract(CAST(:product AS CHAR), '$.stock') AS INTEGER),
  stock_unlimited = CASE WHEN json_extract(CAST(:product AS CHAR), '$.stock') IS NULL THEN 1 ELSE 0 END,
  update_date = datetime('now')
WHERE
  product_code = json_extract(CAST(:product AS CHAR), '$.productCode')
  AND class_category_id1 IS NULL
  AND class_category_id2 IS NULL;

UPDATE
  dtb_product
SET
  name = json_extract(CAST(:product AS CHAR), '$.productName'),
  product_status_id = CAST(json_extract(CAST(:product AS CHAR), '$.productStatus') AS INTEGER),
  description_detail = json_extract(CAST(:product AS CHAR), '$.description'),
  search_word = json_extract(CAST(:product AS CHAR), '$.searchWord'),
  note = json_extract(CAST(:product AS CHAR), '$.note'),
  update_date = datetime('now')
WHERE
  id IN (
    SELECT product_id
    FROM dtb_product_class
    WHERE product_code = json_extract(CAST(:product AS CHAR), '$.productCode')
      AND class_category_id1 IS NULL
      AND class_category_id2 IS NULL
  );

COMMIT;
