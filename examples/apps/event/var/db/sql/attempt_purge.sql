DELETE FROM attempts
 WHERE expires_at <= :now;
