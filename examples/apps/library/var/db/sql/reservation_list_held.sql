SELECT r.id, r.book_id, b.title, b.author, r.member_id, m.name,
       (SELECT COUNT(*) FROM reservations q WHERE q.book_id = r.book_id AND q.queue_no <= r.queue_no AND (q.hold_until IS NULL OR q.hold_until >= :today)),
       r.hold_from, r.hold_until
  FROM reservations r
  JOIN books b ON b.id = r.book_id
  JOIN members m ON m.id = r.member_id
 WHERE r.hold_from <= :today
   AND (r.hold_until IS NULL OR r.hold_until >= :today)
 ORDER BY r.hold_until, b.title, r.id;
