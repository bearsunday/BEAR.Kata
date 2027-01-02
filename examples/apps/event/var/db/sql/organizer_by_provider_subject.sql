SELECT id, name, email
  FROM organizers
 WHERE provider = :provider
   AND subject = :subject;
