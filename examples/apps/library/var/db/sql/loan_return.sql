UPDATE loans
   SET returned_on = :returnedOn
 WHERE id = :loanId
   AND returned_on IS NULL;
