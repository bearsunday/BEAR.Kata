UPDATE organizers
   SET provider = :provider,
       subject = :subject
 WHERE id = :organizerId
   AND provider IS NULL;
