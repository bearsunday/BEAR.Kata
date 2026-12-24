SELECT provider, subject, member_id
FROM member_identities
WHERE member_id = :memberId
ORDER BY provider, subject
