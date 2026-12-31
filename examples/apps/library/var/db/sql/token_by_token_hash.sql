SELECT m.id, m.name, m.is_staff, m.password_hash
  FROM tokens t
  JOIN members m ON m.id = t.member_id
 WHERE t.token_hash = :tokenHash
   AND t.expires_at > :now;
