DELETE FROM
  dtb_customer_favorite_product
WHERE
  (:customerId GLOB '[0-9]*' AND :customerId NOT GLOB '*[^0-9]*')
  AND customer_id = CAST(:customerId AS INTEGER)
  AND product_id IN (
    SELECT pc.product_id
    FROM dtb_product_class pc
    WHERE pc.product_code = :productCode
      AND pc.class_category_id1 IS NULL
      AND pc.class_category_id2 IS NULL
  )
