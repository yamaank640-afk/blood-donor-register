<?php
declare(strict_types=1);

const ELIGIBILITY_DAYS = 90;
const PHONE_PREFIX = '03';
const PHONE_LENGTH = 11;
const NAME_LIMIT = 100;
const CITY_LIMIT = 100;
const FIRST_DONATION_DATE = '1000-01-01';
const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

function connectDatabase(): PDO
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $database = getenv('DB_NAME') ?: 'blood_donor_register';
    $user = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASSWORD') ?: '';

    return new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function textValue(array $source, string $field): string
{
    return is_string($source[$field] ?? null) ? $source[$field] : '';
}

function phonePattern(): string
{
    return '^' . PHONE_PREFIX . '[0-9]{' . (PHONE_LENGTH - strlen(PHONE_PREFIX)) . '}$';
}

function phoneError(string $phone): string
{
    if (preg_match('~' . phonePattern() . '~D', $phone)) {
        return '';
    }
    if ($phone === '') {
        return 'Enter the phone number.';
    }
    if (!ctype_digit($phone)) {
        return 'Use only digits 0–9 in the phone number.';
    }
    if (strlen($phone) !== PHONE_LENGTH) {
        return 'Enter exactly ' . PHONE_LENGTH . ' digits for the phone number.';
    }
    return 'Start the phone number with ' . PHONE_PREFIX . '.';
}

function validateDonor(array $form, DateTimeImmutable $today): array
{
    $errors = [];
    $name = trim($form['name']);
    $city = trim($form['city']);
    if ($name === '') {
        $errors['name'] = 'Enter the donor name.';
    } elseif (!mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > NAME_LIMIT) {
        $errors['name'] = 'Enter a name of at most ' . NAME_LIMIT . ' characters.';
    }
    if (!in_array($form['blood_group'], BLOOD_GROUPS, true)) {
        $errors['blood_group'] = 'Select a blood group.';
    }
    $phoneError = phoneError($form['phone']);
    if ($phoneError !== '') {
        $errors['phone'] = $phoneError;
    }
    if ($city === '') {
        $errors['city'] = 'Enter the city.';
    } elseif (!mb_check_encoding($city, 'UTF-8') || mb_strlen($city, 'UTF-8') > CITY_LIMIT) {
        $errors['city'] = 'Enter a city of at most ' . CITY_LIMIT . ' characters.';
    }

    $dateText = $form['last_donation'];
    $date = strpos($dateText, "\0") === false
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $dateText, $today->getTimezone())
        : false;
    if (!$date || $date->format('Y-m-d') !== $dateText || $dateText < FIRST_DONATION_DATE) {
        $errors['last_donation'] = 'Enter a valid last donation date.';
    } elseif ($date > $today) {
        $errors['last_donation'] = 'Choose today or an earlier date for the last donation.';
    }
    return $errors;
}

function donationStatus(string $date, DateTimeImmutable $today): string
{
    $lastDonation = new DateTimeImmutable($date, $today->getTimezone());
    $elapsed = (int) $lastDonation->diff($today)->format('%r%a');
    $remaining = ELIGIBILITY_DAYS - $elapsed;
    if ($remaining <= 0) {
        return 'Eligible';
    }
    return $remaining . ($remaining === 1 ? ' day left' : ' days left');
}

function findDonor(PDO $database, int $id): ?array
{
    $query = $database->prepare('SELECT * FROM donors WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function redirectWithNotice(string $message, bool $error = false): void
{
    $_SESSION['notice'] = ['message' => $message, 'error' => $error];
    header('Location: ./index.php?result=1#notice', true, 303);
    exit;
}

function csvText(string $value): string
{
    // A spreadsheet may treat text entered by a user as a formula.
    return preg_match('/^[\x00-\x20]*[=+\-@]|^[\t\r\n]/', $value) ? "'" . $value : $value;
}

function exportDonors(array $donors, DateTimeImmutable $today): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="blood-donors.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['ID', 'Donor name', 'Blood group', 'Phone', 'City', 'Last donation date', 'Status'], ',', '"', '');
    foreach ($donors as $donor) {
        fputcsv($output, [
            $donor['id'], csvText($donor['name']), $donor['blood_group'],
            $donor['phone'], csvText($donor['city']), $donor['last_donation'],
            donationStatus($donor['last_donation'], $today),
        ], ',', '"', '');
    }
    fclose($output);
    exit;
}
