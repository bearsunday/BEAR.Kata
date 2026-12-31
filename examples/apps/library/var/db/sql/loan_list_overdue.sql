SELECT l.id, l.book_id, b.title, l.member_id, m.name, m.phone, l.due_on
  FROM loans l
  JOIN books b ON b.id = l.book_id
  JOIN members m ON m.id = l.member_id
 WHERE l.returned_on IS NULL
   AND l.due_on < :today
 ORDER BY l.due_on, l.member_id, l.id;
