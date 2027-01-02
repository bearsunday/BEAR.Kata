INSERT INTO applications (id, event_id, attendee_name, email, applied_at, idempotency_key)
VALUES (:applicationId, :eventId, :attendeeName, :email, :appliedAt, :idempotencyKey);
