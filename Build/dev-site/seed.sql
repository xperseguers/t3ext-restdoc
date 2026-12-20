-- Page tree, content elements and templates of the demo site, derived from the production database of lionsbase.org
-- (TYPO3 6.2: pages 890, 899, 904, 906, 907, 919, 920, tt_content 148, 149, 181, 182, sys_template 18, 21, 22).
-- Single language site, the documentation in other languages is emulated with sibling pages, as in production.
-- Idempotent: re-running the script recreates the records with UIDs 1000-1099.

DELETE FROM pages WHERE uid BETWEEN 1000 AND 1099;
DELETE FROM tt_content WHERE uid BETWEEN 1000 AND 1099;
DELETE FROM sys_template WHERE uid BETWEEN 1000 AND 1099;

INSERT INTO pages (uid, pid, sorting, title, slug, doktype, is_siteroot, perms_userid, perms_groupid, perms_user, perms_group, perms_everybody, crdate, tstamp) VALUES
(1000, 0,    256, 'LionsBase',     '/',                                       1, 1, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1001, 1000, 256, 'Resources',     '/resources',                              1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1002, 1001, 256, 'Documentation', '/resources/documentation',                1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1003, 1002, 256, 'English',       '/resources/documentation/english',        1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1004, 1002, 512, 'Français',      '/resources/documentation/francais',       1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1005, 1003, 256, 'Search',        '/resources/documentation/english/search', 1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1006, 1004, 256, 'Recherche',     '/resources/documentation/francais/recherche', 1, 0, 1, 1, 31, 27, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Content elements as migrated by the upgrade wizard (CType restdoc_pi1; production has CType=list, list_type=restdoc_pi1)
INSERT INTO tt_content (uid, pid, sorting, colPos, sys_language_uid, CType, header, header_layout, pi_flexform, crdate, tstamp) VALUES
(1000, 1003, 256, 0, 0, 'restdoc_pi1', 'ReStructuredText', 100, '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF"><field index="path"><value index="vDEF">fileadmin/_rest/lionsbase/en/</value></field><field index="mode"><value index="vDEF">BODY</value></field></language></sheet></data></T3FlexForms>', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1001, 1004, 256, 0, 0, 'restdoc_pi1', 'ReStructuredText', 100, '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF"><field index="path"><value index="vDEF">fileadmin/_rest/lionsbase/fr/</value></field><field index="mode"><value index="vDEF">BODY</value></field></language></sheet></data></T3FlexForms>', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1002, 1005, 256, 0, 0, 'restdoc_pi1', 'Search within English Documentation', 0, '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF"><field index="path"><value index="vDEF">fileadmin/_rest/lionsbase/en/</value></field><field index="mode"><value index="vDEF">SEARCH</value></field><field index="rootPage"><value index="vDEF">1003</value></field></language></sheet></data></T3FlexForms>', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1003, 1006, 256, 0, 0, 'restdoc_pi1', 'Recherche dans la documentation française', 0, '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF"><field index="path"><value index="vDEF">fileadmin/_rest/lionsbase/fr/</value></field><field index="mode"><value index="vDEF">SEARCH</value></field><field index="rootPage"><value index="vDEF">1004</value></field></language></sheet></data></T3FlexForms>', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO sys_template (uid, pid, sorting, title, root, clear, include_static_file, constants, config, crdate, tstamp) VALUES
(1000, 1000, 256, 'LionsBase demo', 1, 3, 'EXT:restdoc/Configuration/TypoScript/,EXT:restdoc/Configuration/TypoScript/Bootstrap5/', '@import ''EXT:restdoc/Build/dev-site/constants.typoscript''', '@import ''EXT:restdoc/Build/dev-site/setup.typoscript''', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1001, 1004, 256, '+Documentation française', 0, 0, '', 'plugin.tx_restdoc.path = fileadmin/_rest/lionsbase/fr/', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1002, 1006, 256, '+search', 0, 0, '', 'plugin.tx_restdoc.path = fileadmin/_rest/lionsbase/fr/', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
