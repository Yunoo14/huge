# Laborberichte – ITL12 SEN – HUGE Framework

Dieses Repository basiert auf dem PHP-Framework [HUGE](https://github.com/panique/huge) (MIT-Lizenz) und ist für PHP 8.4 / MySQL 8 angepasst.
Wie man es einrichtet und was HUGE ursprünglich mitbringt, steht in [README_HUGE.md](README_HUGE.md).

| Übung | Thema |
|---|---|
| [A5](#a5--benutzerregistrierung--admin) | Registrierung ohne Captcha, nur Admins legen Benutzer an |
| [A6](#a6--benutzerverwaltung--jquery-datatables) | Benutzergruppen, Gruppe im Admin-Bereich wählen, Benutzerliste als DataTable |

## A5 – Benutzerregistrierung & Admin

### Aufgabenstellung

**Anpassung der Registrierung ohne Captcha**
Die Registrierung soll ohne Captcha und ohne E-Mail-Verifikation möglich sein. Dafür wird das Captcha-Feature entweder deaktiviert oder entfernt. Neue Benutzer sollen gleich nach der Registrierung aktiviert sein, auch ohne E-Mail-Bestätigung.

**Administratoren legen User an**
Nur Administratoren sollen mit demselben Formular neue User anlegen können.

### Umgebung

| | |
|---|---|
| Framework | HUGE 3.3.1 (MVC, PHP) |
| Server | Apache, virtueller Host `http://huge.test`, DocumentRoot `public/` |
| Datenbank | MySQL, Tabellen aus `application/_installation/` |
| Testkonten | `demo` (Administrator, `user_account_type` 7) und `demo2` (normaler Benutzer), beide aus dem Installations-SQL |

### Lösung

Geändert wurden sechs Dateien im Ordner `application`. Die Datenbank bleibt so, wie sie ist.

| Datei | Änderung |
|---|---|
| `view/register/index.php` | Captcha aus dem Formular entfernt, Überschrift und Button umbenannt |
| `model/RegistrationModel.php` | keine Captcha-Prüfung mehr, Benutzer wird gleich aktiviert, keine Verifikations-Mail |
| `config/texts.php` | Erfolgsmeldung ohne Hinweis auf einen Bestätigungslink |
| `controller/RegisterController.php` | Formular und Verarbeitung nur für Administratoren |
| `view/_templates/header.php` | Menüpunkt „Register“ für Gäste entfernt, „Create user“ für Admins ergänzt |
| `view/login/index.php` | Register-Link durch einen Hinweis ersetzt |

#### 1. Registrierung ohne Captcha

**`view/register/index.php`**: Das Captcha-Bild, das Eingabefeld und der Link „Reload Captcha“ sind aus dem Formular entfernt. Es bleiben Benutzername, zweimal E-Mail und zweimal Passwort.

```php
<form method="post" action="<?php echo Config::get('URL'); ?>register/register_action">
    <input type="text" pattern="[a-zA-Z0-9]{2,64}" name="user_name" ... required />
    <input type="text" name="user_email" ... required />
    <input type="text" name="user_email_repeat" ... required />
    <input type="password" name="user_password_new" pattern=".{6,}" ... />
    <input type="password" name="user_password_repeat" pattern=".{6,}" ... />
    <input type="submit" value="Create user" />
</form>
```

**`model/RegistrationModel.php` – `registrationInputValidation()`**: Der Parameter `$captcha` und die Prüfung mit `CaptchaModel::checkCaptcha()` sind entfernt. Das `CaptchaModel` selbst bleibt im Projekt, weil die Seite „Passwort vergessen“ es noch verwendet.

```php
public static function registrationInputValidation($user_name, $user_password_new,
        $user_password_repeat, $user_email, $user_email_repeat)
{
    if (self::validateUserName($user_name)
        AND self::validateUserEmail($user_email, $user_email_repeat)
        AND self::validateUserPassword($user_password_new, $user_password_repeat)) {
        return true;
    }
    return false;
}
```

#### 2. Automatische Aktivierung ohne E-Mail-Verifikation

**`model/RegistrationModel.php` – `writeNewUserToDatabase()`**: Der Benutzer wird gleich mit `user_active = 1` und ohne Aktivierungs-Hash gespeichert.

```php
$sql = "INSERT INTO users (user_name, user_password_hash, user_email,
            user_creation_timestamp, user_active, user_activation_hash, user_provider_type)
        VALUES (:user_name, :user_password_hash, :user_email,
            :user_creation_timestamp, 1, NULL, :user_provider_type)";
```

**`model/RegistrationModel.php` – `registerNewUser()`**: Folgende Teile sind entfernt:

- das Erzeugen des Aktivierungs-Hashs
- der Aufruf von `sendVerificationEmail()`
- das Zurückrollen, wenn der Mailversand fehlschlägt

```php
if (!self::writeNewUserToDatabase($user_name, $user_password_hash, $user_email, time())) {
    Session::add('feedback_negative', Text::get('FEEDBACK_ACCOUNT_CREATION_FAILED'));
    return false;
}
...
Session::add('feedback_positive', Text::get('FEEDBACK_ACCOUNT_SUCCESSFULLY_CREATED'));
return true;
```

**`config/texts.php`**: Die Erfolgsmeldung verweist nicht mehr auf einen Bestätigungslink.

```php
"FEEDBACK_ACCOUNT_SUCCESSFULLY_CREATED" => "The account has been created successfully
    and is already activated. The user can log in right away.",
```

#### 3. Nur Administratoren legen Benutzer an

**`controller/RegisterController.php`**: Formular und Verarbeitung prüfen mit `Auth::checkAdminAuthentication()`, ob ein Administrator angemeldet ist (`user_account_type` 7). Alle anderen werden zum Login umgeleitet.

Die Prüfung steht in den beiden Methoden und nicht im Konstruktor, weil `showCaptcha()` für „Passwort vergessen“ öffentlich bleiben muss. Nach dem Anlegen kommt der Administrator zurück zur Benutzerliste.

```php
public function index()
{
    Auth::checkAdminAuthentication();
    $this->View->render('register/index');
}

public function register_action()
{
    Auth::checkAdminAuthentication();

    $registration_successful = RegistrationModel::registerNewUser();

    if ($registration_successful) {
        Redirect::to('admin/index');
    } else {
        Redirect::to('register/index');
    }
}
```

**`view/_templates/header.php` und `view/login/index.php`**:

- Der Menüpunkt „Register“ für Gäste ist entfernt.
- Administratoren sehen neben „Admin“ den neuen Punkt „Create user“.
- Auf der Login-Seite steht statt des Register-Links der Hinweis, dass Konten vom Administrator angelegt werden.

```php
<?php if (Session::get("user_account_type") == 7) : ?>
    <li ...><a href="<?php echo Config::get('URL'); ?>admin/">Admin</a></li>
    <li ...><a href="<?php echo Config::get('URL'); ?>register/index">Create user</a></li>
<?php endif; ?>
```

### Test

Getestet wurde im Browser und zusätzlich mit `curl`. Alle geänderten Dateien sind mit `php -l` geprüft.

| Fall | Ergebnis |
|---|---|
| Gast ruft `/register/index` auf | Umleitung auf `/login`, kein Register-Link |
| Gast schickt das Formular direkt an `/register/register_action` | Umleitung auf `/login`, kein Benutzer angelegt |
| Normaler Benutzer (`demo2`) ruft `/register/index` auf | Umleitung auf `/login` |
| Admin (`demo`) öffnet „Create user“ | Formular ohne Captcha |
| Admin legt den Benutzer „maxmuster“ an | Erfolgsmeldung, Benutzer steht in der Liste mit „Activated: Yes“ |
| Neuer Benutzer meldet sich an | Login funktioniert sofort, ohne E-Mail |
| Neuer Benutzer ruft `/register/index` auf | Sitzung wird beendet, Umleitung auf `/login` |
| Captcha-Bild für „Passwort vergessen“ (`/register/showCaptcha`) | lädt weiterhin (HTTP 200, `image/jpeg`) |

### Screenshots

![Startseite als Gast](_pictures/a5/1-gast-startseite.jpg)
*Abbildung 1: Startseite als Gast. Im Menü gibt es keinen Punkt „Register“ mehr.*

![Gast wird zum Login umgeleitet](_pictures/a5/2-gast-register-umleitung.jpg)
*Abbildung 2: Ein Gast ruft `/register/index` direkt auf und landet beim Login mit dem Hinweis „New accounts are created by an administrator“. Dieselbe Seite erscheint, wenn ein normaler Benutzer `/register/index` aufruft: `Auth::checkAdminAuthentication()` beendet dann seine Sitzung.*

![Admin-Formular ohne Captcha](_pictures/a5/3-admin-formular.jpg)
*Abbildung 3: Admin „demo“ mit dem neuen Menüpunkt „Create user“ und dem ausgefüllten Formular ohne Captcha.*

![Erfolgsmeldung und Benutzerliste](_pictures/a5/4-admin-erfolg-liste.jpg)
*Abbildung 4: Nach „Create user“ erscheint die Erfolgsmeldung. Der neue Benutzer „maxmuster“ steht in der Admin-Liste mit „Activated: Yes“.*

![Neuer Benutzer ist angemeldet](_pictures/a5/5-neuer-user-dashboard.jpg)
*Abbildung 5: „maxmuster“ meldet sich sofort ohne E-Mail-Bestätigung an. Er sieht weder „Admin“ noch „Create user“ im Menü.*

### Fazit

Captcha und E-Mail-Verifikation sind aus der Registrierung entfernt, neue Benutzer sind sofort aktiv. Benutzer anlegen kann nur noch ein angemeldeter Administrator, und zwar mit dem bisherigen Registrierungsformular. Die Seite „Passwort vergessen“ funktioniert unverändert weiter.

## A6 – Benutzerverwaltung / jQuery DataTables

### Aufgabenstellung

In HUGE gibt es Benutzergruppen bisher nur über den Typ im Datenbankfeld `user_account_type`. Dazu soll eine eigene Tabelle angelegt werden, die die Gruppe definiert und ihr einen Namen gibt: Admin = 7, Gast = 1, normaler User = 2. Die Werte 3 bis 6 bleiben für spätere Gruppen frei.

In der Benutzeransicht des Admins soll die Gruppe auswählbar sein. Außerdem soll es eine neue Ansicht mit allen Benutzern und ihren Gruppen geben. Diese Ansicht sieht jeder, aber dort kann niemand etwas ändern. Die Liste wird mit jQuery und [DataTables](https://datatables.net/) umgesetzt.

### Lösung

| Datei | Änderung |
|---|---|
| `_installation/04-create-table-user-groups.sql` | neue Tabelle `user_groups`, drei Gruppen, Fremdschlüssel von `users` |
| `model/UserGroupModel.php` | neu: Gruppen lesen, Gruppenname, Gruppe eines Benutzers setzen |
| `model/UserModel.php` | Benutzerliste holt die Gruppe per `LEFT JOIN` dazu |
| `controller/AdminController.php` | Gruppen an die Ansicht übergeben, neue Aktion `changeUserGroup_action` |
| `view/admin/index.php` | neue Spalte „Group“ mit Auswahlliste und „Save“ |
| `controller/UsersController.php` | neu: Benutzerliste für alle angemeldeten Benutzer |
| `view/users/index.php` | neu: Liste als DataTable (jQuery 3.7.1, DataTables 2.1.8) |
| `view/_templates/header.php` | Menüpunkt „Users“ ergänzt, „Change account type“ entfernt |
| `controller/UserController.php`, `view/user/index.php` | kein Selbstwechsel der Gruppe mehr, „My Account“ zeigt den Gruppennamen |
| `config/texts.php` | Meldungen für den Gruppenwechsel |

#### 1. Tabelle für die Gruppen

**`_installation/04-create-table-user-groups.sql`**: Die neue Tabelle `user_groups` gibt jeder Gruppe einen Namen. `group_id` entspricht dem Wert in `users.user_account_type`.

Ein Fremdschlüssel sorgt dafür, dass jeder Benutzer in einer vorhandenen Gruppe ist. Versucht man in der Datenbank zum Beispiel `user_account_type = 5` zu setzen, lehnt MySQL das mit Fehler 1452 ab.

```sql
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

ALTER TABLE `huge`.`users`
  ADD CONSTRAINT `fk_users_user_groups`
  FOREIGN KEY (`user_account_type`) REFERENCES `huge`.`user_groups` (`group_id`)
  ON UPDATE CASCADE;
```

Eine neue Gruppe, zum Beispiel 3, braucht nur eine neue Zeile in `user_groups`. Sie erscheint dann automatisch in der Auswahl des Admins.

#### 2. Gruppe in der Admin-Ansicht auswählen

**`model/UserModel.php` – `getPublicProfilesOfAllUsers()`**: Die Liste aller Benutzer holt die Gruppe gleich mit.

```php
$sql = "SELECT u.user_id, u.user_name, u.user_email, u.user_active, u.user_has_avatar, u.user_deleted,
               u.user_account_type, g.group_name
        FROM users u
        LEFT JOIN user_groups g ON g.group_id = u.user_account_type
        ORDER BY u.user_id";
```

**`view/admin/index.php`**: In jeder Zeile gibt es eine Auswahlliste mit allen Gruppen aus der Tabelle. Die aktuelle Gruppe ist vorausgewählt. Beim eigenen Konto ist die Liste gesperrt.

```php
<form action="<?= Config::get("URL"); ?>admin/changeUserGroup_action" method="post" class="group-form">
    <input type="hidden" name="user_id" value="<?= $user->user_id; ?>" />
    <select name="group_id" <?php if ($user->user_id == Session::get('user_id')) { ?> disabled <?php } ?>>
        <?php foreach ($this->groups as $group) { ?>
            <option value="<?= $group->group_id; ?>"
                <?php if ($group->group_id == $user->user_account_type) { ?> selected <?php } ?>>
                <?= $group->group_name; ?>
            </option>
        <?php } ?>
    </select>
    <input type="submit" value="Save" />
</form>
```

**`controller/AdminController.php`**: Die neue Aktion liegt im Admin-Controller. Dessen Konstruktor prüft schon mit `Auth::checkAdminAuthentication()`, ob ein Admin angemeldet ist.

```php
public function changeUserGroup_action()
{
    UserGroupModel::setUserGroup(Request::post('user_id'), Request::post('group_id'));
    Redirect::to("admin");
}
```

**`model/UserGroupModel.php` – `setUserGroup()`**: Vor dem Speichern laufen drei Prüfungen:

- Der Admin ändert nicht seine eigene Gruppe, sonst könnte er sich selbst aussperren.
- Die Gruppe gibt es in `user_groups`.
- Den Benutzer gibt es.

Danach wird `session_id` geleert. HUGE meldet den Benutzer dadurch beim nächsten Seitenaufruf ab, und beim neuen Login kommt die neue Gruppe in seine Session.

```php
if ($userId == Session::get('user_id')) {
    Session::add('feedback_negative', Text::get('FEEDBACK_USER_GROUP_CANT_CHANGE_OWN'));
    return false;
}
if (!ctype_digit((string)$groupId) OR !self::groupExists($groupId)) {
    Session::add('feedback_negative', Text::get('FEEDBACK_USER_GROUP_DOES_NOT_EXIST'));
    return false;
}
...
$query = $database->prepare("UPDATE users SET user_account_type = :group_id, session_id = NULL
                             WHERE user_id = :user_id LIMIT 1");
$query->execute(array(':group_id' => $groupId, ':user_id' => $userId));
```

**`controller/UserController.php`**: HUGE hatte unter „My Account“ den Punkt „Change account type“. Damit konnte jeder Benutzer selbst zwischen Typ 1 und 2 wechseln, also sich selbst vom Gast zum normalen User machen.

Weil jetzt der Admin die Gruppen vergibt, sind der Menüpunkt und beide Aktionen gesperrt. Ein direkter Aufruf führt zurück zu „My Account“ mit dem Hinweis, dass nur ein Administrator die Gruppe ändern kann. „My Account“ zeigt jetzt den Gruppennamen statt nur der Zahl.

#### 3. Benutzerliste für alle als DataTable

**`controller/UsersController.php`**: Der Controller ist von der Admin-Ansicht abgeleitet. Statt der Admin-Prüfung steht im Konstruktor `Auth::checkAuthentication()`, die Liste sehen also alle angemeldeten Benutzer, egal in welcher Gruppe. Es gibt nur die Aktion `index`, also nichts, womit man etwas ändern könnte.

```php
class UsersController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        Auth::checkAuthentication();
    }

    public function index()
    {
        $this->View->render('users/index', array(
            'users' => UserModel::getPublicProfilesOfAllUsers())
        );
    }
}
```

**`view/users/index.php`**: Die Tabelle zeigt Id, Avatar, Benutzername, Gruppe, Aktivierung und Status. E-Mail-Adressen sind nicht dabei, die sieht nur der Admin.

jQuery und DataTables kommen vom CDN, mit `integrity`-Prüfsumme. `$(document).ready()` macht die Tabelle erst zur DataTable, wenn die Seite geladen ist. DataTables bringt Suche, Sortierung und Seitenaufteilung mit. Die Avatar-Spalte ist von Sortierung und Suche ausgenommen.

```html
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css" ... />
<script src="https://code.jquery.com/jquery-3.7.1.min.js" ...></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js" ...></script>
...
<table id="user-list" class="overview-table display">
    <thead><tr><th>Id</th><th>Avatar</th><th>Username</th><th>Group</th><th>Activated ?</th><th>Status</th></tr></thead>
    <tbody> ... eine Zeile pro Benutzer ... </tbody>
</table>

<script>
    $(document).ready(function () {
        $('#user-list').DataTable({
            order: [[0, 'asc']],
            pageLength: 10,
            columnDefs: [
                { targets: 1, orderable: false, searchable: false }
            ]
        });
    });
</script>
```

Im Menü steht für angemeldete Benutzer der neue Punkt „Users“.

### Test

Getestet wurde im Browser und zusätzlich mit `curl`. Alle geänderten Dateien sind mit `php -l` geprüft.

| Fall | Ergebnis |
|---|---|
| Gast (nicht angemeldet) ruft `/users/index` auf | Umleitung auf `/login` |
| Gast schickt direkt an `/admin/changeUserGroup_action` | Umleitung auf `/login`, nichts geändert |
| `demo2` (Gruppe Gast) ruft `/users/index` auf | Liste mit allen 4 Benutzern und ihren Gruppen, keine E-Mail-Adressen |
| `demo2` schickt an `/admin/changeUserGroup_action` | Umleitung auf `/login`, nichts geändert |
| `demo2` ruft `/user/changeUserRole_action` auf | Hinweis „Your group can only be changed by an administrator.“, Gruppe bleibt Gast |
| Admin öffnet `/admin/index` | Spalte „Group“ mit Auswahl, eigene Zeile gesperrt |
| Admin setzt „maxmuster“ auf „normaler User“ | Erfolgsmeldung, in der Datenbank `user_account_type = 2`, „maxmuster“ wird abgemeldet |
| Admin schickt eine nicht vorhandene Gruppe (5) | „This group does not exist.“ |
| Admin ändert die eigene Gruppe per POST | „You can not change the group of your own account.“ |
| Admin schickt eine nicht vorhandene Benutzer-ID (999) | „This user does not exist.“ |
| `user_account_type = 5` direkt in MySQL setzen | abgelehnt vom Fremdschlüssel (Fehler 1452) |
| Suche „Gast“ in der DataTable | 2 von 4 Einträgen |

### Screenshots

![Admin wählt eine Gruppe aus](_pictures/a6/1-admin-gruppe-auswaehlen.jpg)
*Abbildung 1: Admin-Ansicht mit der neuen Spalte „Group“. Für „maxmuster“ ist „normaler User“ ausgewählt. Die eigene Gruppe von „demo“ ist gesperrt.*

![Gruppe gespeichert](_pictures/a6/2-admin-gruppe-gespeichert.jpg)
*Abbildung 2: Nach „Save“ erscheint die Erfolgsmeldung, „maxmuster“ ist jetzt „normaler User“.*

![Benutzerliste als DataTable](_pictures/a6/3-benutzerliste-datatable.jpg)
*Abbildung 3: „maxmuster“ (kein Admin) öffnet „Users“: alle Benutzer mit Gruppe als DataTable, mit Suche, Sortierung und Seitenaufteilung. Im Menü gibt es kein „Admin“.*

![Suche in der DataTable](_pictures/a6/4-benutzerliste-suche.jpg)
*Abbildung 4: Die Suche „Gast“ filtert die Liste auf 2 von 4 Einträgen.*

![Kein Selbstwechsel der Gruppe](_pictures/a6/5-kein-selbstwechsel.jpg)
*Abbildung 5: Ruft ein Benutzer den alten Kontowechsel direkt auf, kommt er zurück zu „My Account“ mit dem Hinweis, dass nur ein Admin die Gruppe ändern kann. Darunter steht seine Gruppe mit Namen.*

### Fazit

Die Gruppen haben jetzt eine eigene Tabelle mit Namen, und der Fremdschlüssel verhindert Benutzer in nicht vorhandenen Gruppen. Nur der Admin kann die Gruppe eines Benutzers ändern, und zwar in seiner Benutzerliste. Alle angemeldeten Benutzer sehen eine reine Lese-Liste mit Benutzern und Gruppen, umgesetzt mit jQuery und DataTables.
