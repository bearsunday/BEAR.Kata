INSERT INTO reservations (id, book_id, member_id, queue_no, reserved_at)
SELECT :reservationId, :bookId, :memberId, COALESCE(MAX(queue_no), 0) + 1, :reservedAt
  FROM reservations
 WHERE book_id = :bookId;
