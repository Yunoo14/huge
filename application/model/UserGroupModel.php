<?php

/**
 * UserGroupModel
 * Benutzergruppen aus der Tabelle user_groups. Die group_id entspricht users.user_account_type.
 */
class UserGroupModel
{
    /**
     * Alle Gruppen, sortiert nach ID
     *
     * @return array Objekte mit group_id und group_name
     */
    public static function getAllGroups()
    {
        $database = DatabaseFactory::getFactory()->getConnection();

        $query = $database->prepare("SELECT group_id, group_name FROM user_groups ORDER BY group_id");
        $query->execute();

        $groups = $query->fetchAll();
        array_walk_recursive($groups, 'Filter::XSSFilter');

        return $groups;
    }

    /**
     * Name einer Gruppe, oder null wenn es sie nicht gibt
     *
     * @param int $groupId
     * @return string|null
     */
    public static function getGroupName($groupId)
    {
        $database = DatabaseFactory::getFactory()->getConnection();

        $query = $database->prepare("SELECT group_name FROM user_groups WHERE group_id = :group_id LIMIT 1");
        $query->execute(array(':group_id' => $groupId));
        $group = $query->fetch();

        return $group ? Filter::XSSFilter($group->group_name) : null;
    }

    /**
     * Prüft, ob es die Gruppe gibt
     *
     * @param int $groupId
     * @return bool
     */
    public static function groupExists($groupId)
    {
        $database = DatabaseFactory::getFactory()->getConnection();

        $query = $database->prepare("SELECT group_id FROM user_groups WHERE group_id = :group_id LIMIT 1");
        $query->execute(array(':group_id' => $groupId));

        return $query->rowCount() == 1;
    }

    /**
     * Ein Admin setzt die Gruppe eines Benutzers.
     * Der Benutzer wird danach abgemeldet, damit die neue Gruppe bei der nächsten Anmeldung in seine Session kommt.
     *
     * @param int $userId
     * @param int $groupId
     * @return bool
     */
    public static function setUserGroup($userId, $groupId)
    {
        // Eigene Gruppe nicht ändern, sonst sperrt sich der Admin selbst aus
        if ($userId == Session::get('user_id')) {
            Session::add('feedback_negative', Text::get('FEEDBACK_USER_GROUP_CANT_CHANGE_OWN'));
            return false;
        }

        if (!ctype_digit((string)$groupId) OR !self::groupExists($groupId)) {
            Session::add('feedback_negative', Text::get('FEEDBACK_USER_GROUP_DOES_NOT_EXIST'));
            return false;
        }

        $database = DatabaseFactory::getFactory()->getConnection();

        $query = $database->prepare("SELECT user_id FROM users WHERE user_id = :user_id LIMIT 1");
        $query->execute(array(':user_id' => $userId));
        if ($query->rowCount() != 1) {
            Session::add('feedback_negative', Text::get('FEEDBACK_USER_DOES_NOT_EXIST'));
            return false;
        }

        $query = $database->prepare("UPDATE users SET user_account_type = :group_id, session_id = NULL
                                     WHERE user_id = :user_id LIMIT 1");
        $query->execute(array(':group_id' => $groupId, ':user_id' => $userId));

        // rowCount ist 0, wenn die Gruppe schon gesetzt war; der Benutzer existiert (oben geprüft), also kein Fehler
        Session::add('feedback_positive', Text::get('FEEDBACK_USER_GROUP_CHANGED'));
        return true;
    }
}
