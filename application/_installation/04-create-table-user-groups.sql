-- A6: Benutzergruppen
-- Jede Gruppe entspricht einem Wert von users.user_account_type und bekommt einen Namen.
-- 3 bis 6 sind für spätere Gruppen frei.

CREATE TABLE IF NOT EXISTS `huge`.`user_groups` (
 `group_id` tinyint(1) NOT NULL COMMENT 'entspricht users.user_account_type',
 `group_name` varchar(64) COLLATE utf8_unicode_ci NOT NULL COMMENT 'Anzeigename der Gruppe',
 PRIMARY KEY (`group_id`),
 UNIQUE KEY `group_name` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci COMMENT='Benutzergruppen';

INSERT INTO `huge`.`user_groups` (`group_id`, `group_name`) VALUES
  (1, 'Gast'),
  (2, 'normaler User'),
  (7, 'Admin');

-- Jeder Benutzer muss in einer vorhandenen Gruppe sein.
ALTER TABLE `huge`.`users`
  ADD CONSTRAINT `fk_users_user_groups`
  FOREIGN KEY (`user_account_type`) REFERENCES `huge`.`user_groups` (`group_id`)
  ON UPDATE CASCADE;
