USE stock_management_db;
DELIMITER $$
DROP PROCEDURE IF EXISTS adjust_stock$$
CREATE PROCEDURE adjust_stock(
  IN p_product_id INT UNSIGNED,
  IN p_user_id INT UNSIGNED,
  IN p_quantity INT UNSIGNED,
  IN p_direction VARCHAR(20),
  IN p_reason VARCHAR(255)
)
BEGIN
  IF p_quantity IS NULL OR p_quantity = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustment quantity must be greater than zero';
  END IF;
  IF p_direction NOT IN ('adjustment_in','adjustment_out') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustment direction is invalid';
  END IF;
  IF p_reason IS NULL OR CHAR_LENGTH(TRIM(p_reason)) < 3 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A reason is required for stock adjustments';
  END IF;
  INSERT INTO stock_transactions(product_id,user_id,transaction_type,quantity,remarks)
  VALUES(p_product_id,p_user_id,p_direction,p_quantity,TRIM(p_reason));
END$$
DELIMITER ;
