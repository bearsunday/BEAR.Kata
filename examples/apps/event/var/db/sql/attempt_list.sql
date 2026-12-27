SELECT id
  FROM attempts
 WHERE throttle_key = :throttleKey
   AND expires_at > :now;
