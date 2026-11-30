<?php

namespace Api;

use PDO;

/**
 * Angebote und Suchen (Tabelle offer_entries) sowie Anfragen per Mail.
 */
class Entries
{
    const TYPES = ['offer', 'search'];

    private $pdo;
    private $purifier;

    public function __construct(PDO $pdo, \HTMLPurifier $purifier)
    {
        $this->pdo = $pdo;
        $this->purifier = $purifier;
    }

    /** Alle sichtbaren Einträge; eigene zuerst. E-Mail-Adressen anderer werden nie ausgeliefert. */
    public function listAll($ownEmail)
    {
        $stmt = $this->pdo->prepare(
            'SELECT `id`, `type`, `email`, CASE WHEN email = :email THEN 0 ELSE 1 END AS own,
                `name`, `location`, `departure_time_towards`, `departure_time_return`, `seats`, `completed`, `remarks`, `created`, `updated`
             FROM `offer_entries`
             WHERE deleted = 0 AND (SELECT blocked FROM login WHERE email = offer_entries.email LIMIT 1) <> 1
             ORDER BY own ASC, created DESC'
        );
        $stmt->execute([':email' => $ownEmail]);

        $rows = [];
        $ownEntries = [];

        foreach ($stmt->fetchAll() as $entry) {
            $row = [];

            foreach ($entry as $key => $value) {
                if ($key === 'email') {
                    if ($ownEmail !== '' && $ownEmail === $value) {
                        $row['own_entry'] = true;
                        $ownEntries[$entry['type']] = (string) $entry['id'];
                    }
                    continue;
                }

                // gegen XSS: alles, was angezeigt wird, durch HTMLPurifier
                $value = $this->purifier->purify((string) $value);

                if ($key === 'departure_time_towards' || $key === 'departure_time_return') {
                    $value = substr($value, 0, -3);
                } elseif ($key === 'completed') {
                    $value = (int) $value;
                }

                $row[$key] = $value;
            }

            $rows[] = $row;
        }

        Http::success(['result' => $rows, 'own_entries' => $ownEntries]);
    }

    public function getOwn($id, $email)
    {
        $stmt = $this->pdo->prepare(
            'SELECT `id`, `type`, `email`, `name`, `location`, `departure_time_towards`, `departure_time_return`,
                `seats`, `completed`, `remarks`, `created`, `updated`
             FROM `offer_entries` WHERE id = :id AND email = :email AND deleted <> 1 LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':email' => $email]);
        $entry = $stmt->fetch();

        if (!$entry) {
            Http::fail('Eintrag nicht gefunden.');
        }

        $entry['completed'] = (int) $entry['completed'];

        Http::success($entry);
    }

    /**
     * Pflichtfelder und Längen prüfen (das Frontend prüft auch, das hier schützt die Datenbank).
     * Reine Funktion ohne Datenbank, damit sie testbar ist.
     *
     * @return array [bereinigte Felder, Fehlermeldung oder null]
     */
    public static function validate(array $input)
    {
        $get = function ($key) use ($input) {
            return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        };

        $fields = [
            'name' => $get('name'),
            'location' => $get('location'),
            'departure_time_towards' => $get('departure_time_towards'),
            'departure_time_return' => $get('departure_time_return'),
            'seats' => (int) $get('seats'),
            'remarks' => $get('remarks'),
        ];

        foreach (['name', 'location', 'remarks'] as $key) {
            if (mb_strlen($fields[$key]) > 255) {
                return [$fields, 'Eingaben dürfen maximal 255 Zeichen haben.'];
            }
        }

        if ($fields['location'] === '') {
            return [$fields, 'Ort muss ausgefüllt werden.'];
        }

        foreach (['departure_time_towards', 'departure_time_return'] as $key) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $fields[$key])) {
                return [$fields, 'Bitte Abfahrts- und Rückfahrzeit angeben.'];
            }
            $fields[$key] = str_replace('T', ' ', $fields[$key]);
        }

        if ($fields['seats'] < 1 || $fields['seats'] > 10) {
            return [$fields, 'Die Zahl der Plätze muss zwischen 1 und 10 liegen.'];
        }

        return [$fields, null];
    }

    private function validatedFields()
    {
        list($fields, $error) = self::validate($_POST);

        if ($error !== null) {
            Http::fail($error);
        }

        return $fields;
    }

    public function create($type, $email)
    {
        if (!in_array($type, self::TYPES, true)) {
            Http::fail('Unbekannte Art von Eintrag.');
        }

        $stmt = $this->pdo->prepare('SELECT count(*) FROM offer_entries WHERE email = :email AND type = :type AND deleted = 0');
        $stmt->execute([':email' => $email, ':type' => $type]);

        if ((int) $stmt->fetchColumn() > 0) {
            Http::fail('Eintrag bereits vorhanden. Bitte bestehenden Eintrag editieren!');
        }

        $fields = $this->validatedFields();

        $stmt = $this->pdo->prepare(
            'INSERT INTO `offer_entries` (`type`, `email`, `name`, `location`, `departure_time_towards`, `departure_time_return`, `seats`, `completed`, `remarks`)
             VALUES (:type, :email, :name, :location, :departure_time_towards, :departure_time_return, :seats, 0, :remarks)'
        );
        $stmt->execute([
            ':type' => $type,
            ':email' => $email,
            ':name' => $fields['name'],
            ':location' => $fields['location'],
            ':departure_time_towards' => $fields['departure_time_towards'],
            ':departure_time_return' => $fields['departure_time_return'],
            ':seats' => $fields['seats'],
            ':remarks' => $fields['remarks'],
        ]);

        Http::success((int) $this->pdo->lastInsertId());
    }

    /** Ändert den (einzigen) eigenen Eintrag der jeweiligen Art */
    public function update($type, $email)
    {
        if (!in_array($type, self::TYPES, true)) {
            Http::fail('Unbekannte Art von Eintrag.');
        }

        $fields = $this->validatedFields();

        $stmt = $this->pdo->prepare(
            'UPDATE offer_entries SET
                name = :name,
                location = :location,
                departure_time_towards = :departure_time_towards,
                departure_time_return = :departure_time_return,
                seats = :seats,
                completed = :completed,
                remarks = :remarks
             WHERE email = :email AND type = :type AND deleted <> 1
             LIMIT 1'
        );
        $stmt->execute([
            ':type' => $type,
            ':email' => $email,
            ':name' => $fields['name'],
            ':location' => $fields['location'],
            ':departure_time_towards' => $fields['departure_time_towards'],
            ':departure_time_return' => $fields['departure_time_return'],
            ':seats' => $fields['seats'],
            ':completed' => Http::input('completed') === '1' ? 1 : 0,
            ':remarks' => $fields['remarks'],
        ]);

        Http::success((int) Http::input('id'));
    }

    /** E-Mail-Adresse hinter einem (nicht gelöschten) Eintrag, oder null */
    public function ownerEmail($id)
    {
        $stmt = $this->pdo->prepare('SELECT email FROM offer_entries WHERE id = :id AND deleted = 0 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $email = $stmt->fetchColumn();

        return $email === false ? null : $email;
    }

    public function logRequest($offerId, $type, $to, $from, $name, $subject, $text)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO `email_log` (`offer_id`, `type`, `email_to`, `email_from`, `name_field`, `subject_field`, `text_field`)
             VALUES (:offer_id, :type, :email_to, :email_from, :name_field, :subject_field, :text_field)'
        );
        $stmt->execute([
            ':offer_id' => (int) $offerId,
            ':type' => $type,
            ':email_to' => $to,
            ':email_from' => $from,
            ':name_field' => mb_substr($name, 0, 255),
            ':subject_field' => mb_substr($subject, 0, 255),
            ':text_field' => mb_substr($text, 0, 255),
        ]);
    }
}
