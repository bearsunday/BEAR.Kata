SELECT id, event_id, attendee_name, email, applied_at
  FROM applications
 WHERE event_id = :eventId
   AND email = :email
   AND idempotency_key = :idempotencyKey;
