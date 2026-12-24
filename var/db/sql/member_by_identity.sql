SELECT m.id, m.name
FROM member_identities i
JOIN members m ON m.id = i.member_id
WHERE i.provider = :provider AND i.subject = :subject
LIMIT 1
