DELETE FROM attempts
 WHERE throttle_key = :throttleKey;
