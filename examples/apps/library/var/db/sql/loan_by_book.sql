SELECT l.id, l.book_id, b.title, b.author, l.member_id, m.name, l.lent_on, l.due_on, l.returned_on
  FROM loans l
  JOIN books b ON b.id = l.book_id
  JOIN members m ON m.id = l.member_id
 WHERE l.book_id = :bookId
   AND l.returned_on IS NULL;
