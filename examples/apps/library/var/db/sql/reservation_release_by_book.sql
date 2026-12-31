UPDATE reservations
   SET hold_from = NULL, hold_until = NULL
 WHERE book_id = :bookId;
