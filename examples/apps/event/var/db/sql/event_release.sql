UPDATE events
   SET taken = taken - 1
 WHERE id = :eventId;
