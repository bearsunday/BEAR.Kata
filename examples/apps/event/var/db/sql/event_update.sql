UPDATE events
   SET title = COALESCE(:title, title),
       starts_at = COALESCE(:startsAt, starts_at),
       ends_at = COALESCE(:endsAt, ends_at),
       place = COALESCE(:place, place),
       description = COALESCE(:description, description),
       capacity = COALESCE(:capacity, capacity)
 WHERE id = :eventId
   AND status IN ('draft', 'published', 'closed')
   AND starts_at > :now
   AND (status = 'draft' OR (starts_at = COALESCE(:startsAt, starts_at) AND ends_at = COALESCE(:endsAt, ends_at)))
   AND starts_at = COALESCE(:readStartsAt, starts_at)
   AND ends_at = COALESCE(:readEndsAt, ends_at)
   AND taken <= COALESCE(:capacity, capacity);
