SELECT b.id, b.title, b.author,
       (SELECT COUNT(*) FROM reservations r WHERE r.book_id = b.id AND (r.hold_until IS NULL OR r.hold_until >= :today)),
       l.id, l.due_on
  FROM books b
  LEFT JOIN loans l ON l.book_id = b.id AND l.returned_on IS NULL
 WHERE b.id = :bookId;
