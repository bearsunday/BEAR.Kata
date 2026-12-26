SELECT id, event_id, attendee_name, email, applied_at
  FROM applications
 WHERE id = :applicationId;
