WITH RECURSIVE target AS (
    SELECT id FROM users WHERE distributor_id = '96554263'
), downline AS (
    SELECT id FROM target
    UNION DISTINCT
    SELECT child.id
    FROM users AS child
    INNER JOIN downline AS parent ON child.upline_id = parent.id
)
SELECT
    COUNT(CASE WHEN member.skill_level_id = 1 THEN 1 END) AS LM,
    COUNT(CASE WHEN member.skill_level_id = 2 THEN 1 END) AS TM,
    COUNT(CASE WHEN member.skill_level_id = 3 THEN 1 END) AS DM
FROM downline
INNER JOIN users AS member ON member.id = downline.id
WHERE member.id NOT IN (SELECT id FROM target)
  AND LOWER(member.status) = 'active';
