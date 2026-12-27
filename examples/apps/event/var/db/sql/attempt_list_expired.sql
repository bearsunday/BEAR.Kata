SELECT id
  FROM attempts
 WHERE expires_at <= :now
 ORDER BY expires_at, id
 LIMIT 20;
