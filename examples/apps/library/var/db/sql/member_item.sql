SELECT id, name, is_staff, password_hash
  FROM members
 WHERE id = :memberId;
