DELETE FROM reservations
 WHERE book_id = :bookId
   AND hold_until < :today;
