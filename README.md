# Laborberichte – ITL12 SEN – HUGE Framework

Dieses Repository basiert auf dem PHP-Framework [HUGE](https://github.com/panique/huge) (MIT-Lizenz) und ist für PHP 8.4 / MySQL 8 angepasst.
Wie man es einrichtet und was HUGE ursprünglich mitbringt, steht in [README_HUGE.md](README_HUGE.md).

- [A5 – Benutzerregistrierung & Admin](#a5--benutzerregistrierung--admin)
- [A6 – Benutzerverwaltung / jQuery DataTables](#a6--benutzerverwaltung--jquery-datatables)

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

Für das Feld `user_account_type` sollte eine eigene Tabelle angelegt werden, welche den Gruppen einen Namen gibt (Admin = 7, Gast = 1, normaler User = 2, 3–6 frei). Der Admin sollte die Gruppe in seiner Benutzeransicht auswählen können, zudem sollte es eine Liste aller Benutzer und Gruppen als DataTable geben, welche jeder sieht, aber nichts ändern kann.

### Umsetzung

1. Tabelle `user_groups`:

Die neue Tabelle (`application/_installation/04-create-table-user-groups.sql`) enthält die drei Gruppen, die `group_id` entspricht dabei dem Wert in `users.user_account_type`. Ein Fremdschlüssel sorgt dafür, dass ein Benutzer nur in einer Gruppe sein kann, die es auch gibt.

2. Gruppe im Admin-Bereich:

In der Admin-Ansicht gibt es eine neue Spalte „Group“ mit Auswahlliste und „Save“-Button. Die eigene Gruppe kann der Admin nicht ändern, da er sich sonst selbst aussperren könnte. Der alte Punkt „Change account type“, womit sich jeder selbst zum normalen User machen konnte, wurde gesperrt.

3. Benutzerliste:

Unter „Users“ sieht jeder angemeldete Benutzer alle Benutzer mit ihrer Gruppe, natürlich ohne E-Mail-Adressen. jQuery und DataTables werden über ein CDN eingebunden, wodurch Suche, Sortierung und Seitenaufteilung automatisch dabei sind.

### Test

Getestet wurde im Browser sowie mit curl. Ohne Login wird man auf den Login weitergeleitet, normale Benutzer sehen die Liste, können aber nichts ändern, und nur der Admin kann Gruppen vergeben.

### Screenshots

![Admin wählt eine Gruppe aus](_pictures/a6/1-admin-gruppe-auswaehlen.jpg)
*Abbildung 1: Admin-Ansicht mit der neuen Spalte „Group“.*

![Gruppe gespeichert](_pictures/a6/2-admin-gruppe-gespeichert.jpg)
*Abbildung 2: „maxmuster“ wurde auf „normaler User“ gesetzt.*

![Benutzerliste als DataTable](_pictures/a6/3-benutzerliste-datatable.jpg)
*Abbildung 3: Benutzerliste als DataTable aus Sicht von „maxmuster“.*

![Suche in der DataTable](_pictures/a6/4-benutzerliste-suche.jpg)
*Abbildung 4: Suche nach „Gast“.*

![Kein Selbstwechsel der Gruppe](_pictures/a6/5-kein-selbstwechsel.jpg)
*Abbildung 5: Der alte Gruppenwechsel ist gesperrt.*
