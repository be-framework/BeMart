SELECT
  pc.product_code AS productCode,
  pc.stock
FROM
  dtb_product_class pc
WHERE
  pc.class_category_id1 IS NULL
  AND pc.class_category_id2 IS NULL
  AND pc.product_code IN (:productCodes)
