SELECT b.id AS bookId, b.title, b.author,
       (SELECT COUNT(*) FROM reservations r WHERE r.book_id = b.id AND (r.hold_until IS NULL OR r.hold_until >= :today)) AS waitingCount,
       l.id AS loanId
  FROM books b
  LEFT JOIN loans l ON l.book_id = b.id AND l.returned_on IS NULL
 WHERE :keyword = ''
    OR INSTR(LOWER(REPLACE(REPLACE(b.title, ' ', ''), '　', '')), LOWER(:keyword)) > 0
    OR INSTR(LOWER(REPLACE(REPLACE(b.author, ' ', ''), '　', '')), LOWER(:keyword)) > 0
 ORDER BY b.title, b.author, b.id;
