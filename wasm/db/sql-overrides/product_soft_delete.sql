UPDATE
  dtb_product
SET
  product_status_id = 3,
  update_date = datetime('now')
WHERE
  id IN (
    SELECT pc.product_id
    FROM dtb_product_class pc
    WHERE pc.product_code = :productCode
      AND pc.class_category_id1 IS NULL
      AND pc.class_category_id2 IS NULL
  )
  AND product_status_id <> 3
