INSERT INTO attempts (id, throttle_key, expires_at)
SELECT :attemptId, :throttleKey, :expiresAt
  FROM (SELECT COUNT(*) AS tries
          FROM attempts
         WHERE throttle_key = :throttleKey
           AND expires_at > :now) recent
 WHERE recent.tries < :limit;
