UPDATE reservations
   SET hold_from = :holdFrom, hold_until = :holdUntil
 WHERE id = :reservationId;
