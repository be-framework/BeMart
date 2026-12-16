UPDATE
  dtb_product
SET
  product_status_id = :newStatus,
  update_date = datetime('now')
WHERE
  id IN (
    SELECT pc.product_id
    FROM dtb_product_class pc
    WHERE pc.class_category_id1 IS NULL
      AND pc.class_category_id2 IS NULL
      AND pc.product_code IN (SELECT value FROM json_each(:productCodes))
  )
  AND product_status_id <> :newStatus;

SELECT
  changes() AS changed_count
