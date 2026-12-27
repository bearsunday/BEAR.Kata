SELECT id
  FROM attempts
 WHERE expires_at <= :now
 ORDER BY id;
