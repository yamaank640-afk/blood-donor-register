<?php
declare(strict_types=1);

require __DIR__ . '/donors.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$today = new DateTimeImmutable('today', new DateTimeZone(getenv('APP_TIMEZONE') ?: 'Asia/Karachi'));
$notice = isset($_GET['result']) ? ($_SESSION['notice'] ?? null) : null;
if ($notice) {
    unset($_SESSION['notice']);
}
$fields = [
    'name' => 'Donor name',
    'blood_group' => 'Blood group',
    'phone' => 'Phone number',
    'city' => 'City',
    'last_donation' => 'Last donation date',
];
$form = array_fill_keys(array_keys($fields), '');
$errors = [];
$editId = null;
$deleteDonor = null;
$databaseError = false;
$donors = [];

try {
    $database = connectDatabase();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], textValue($_POST, 'csrf'))) {
            redirectWithNotice('The form expired. Please try again.', true);
        }

        $action = textValue($_POST, 'action');
        if (!in_array($action, ['create', 'update', 'delete'], true)) {
            redirectWithNotice('That action is unavailable.', true);
        }

        $id = filter_var(textValue($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($action !== 'create' && (!$id || !($existing = findDonor($database, $id)))) {
            redirectWithNotice('That donor record no longer exists.', true);
        }

        if ($action === 'delete') {
            $delete = $database->prepare('DELETE FROM donors WHERE id = ?');
            $delete->execute([$id]);
            if ($delete->rowCount() === 0) {
                redirectWithNotice('That donor record no longer exists.', true);
            }
            redirectWithNotice('Deleted donor ' . $existing['name'] . '.');
        }

        foreach ($fields as $field => $label) {
            $form[$field] = textValue($_POST, $field);
        }
        $editId = $action === 'update' ? $id : null;
        $errors = validateDonor($form, $today);
        if (!$errors) {
            $name = trim($form['name']);
            $values = [$name, $form['blood_group'], $form['phone'], trim($form['city']), $form['last_donation']];
            if ($editId) {
                $save = $database->prepare(
                    'UPDATE donors SET name = ?, blood_group = ?, phone = ?, city = ?, last_donation = ? WHERE id = ?'
                );
                $save->execute([...$values, $editId]);
                if ($save->rowCount() === 0 && !findDonor($database, $editId)) {
                    redirectWithNotice('That donor record no longer exists.', true);
                }
                redirectWithNotice('Updated donor ' . $name . '.');
            }
            $save = $database->prepare(
                'INSERT INTO donors (name, blood_group, phone, city, last_donation) VALUES (?, ?, ?, ?, ?)'
            );
            $save->execute($values);
            redirectWithNotice('Added donor ' . $name . '.');
        }
        http_response_code(422);
    } else {
        $edit = filter_var(textValue($_GET, 'edit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $delete = filter_var(textValue($_GET, 'delete'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($edit) {
            $donor = findDonor($database, $edit);
            if (!$donor) {
                redirectWithNotice('That donor record no longer exists.', true);
            }
            $editId = $edit;
            $form = array_intersect_key($donor, $fields);
        } elseif ($delete) {
            $deleteDonor = findDonor($database, $delete);
            if (!$deleteDonor) {
                redirectWithNotice('That donor record no longer exists.', true);
            }
        }
    }
    $donors = $database->query('SELECT * FROM donors ORDER BY id DESC')->fetchAll();
    if (textValue($_GET, 'export') === 'csv' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        exportDonors($donors, $today);
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    $databaseError = true;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blood Donor Register</title>
    <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
    <script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="shell header-inner">
            <span class="brand-mark" aria-hidden="true"><span></span></span>
            <h1>Blood Donor Register</h1>
            <span class="pulse" aria-hidden="true"></span>
            <time class="today" datetime="<?= $today->format('Y-m-d') ?>"><?= $today->format('D, j M Y') ?></time>
        </div>
    </header>
    <main class="shell">
        <?php if ($databaseError): ?>
            <p class="notice error-box" role="alert">The register could not connect to or save in the database. Check the XAMPP setup in the README and try again.</p>
        <?php endif; ?>
        <?php if ($notice): ?>
            <p id="notice" class="notice <?= $notice['error'] ? 'error-box' : 'success-box' ?>" role="status" tabindex="-1" autofocus><?= h($notice['message']) ?></p>
        <?php endif; ?>

        <div class="workspace">
            <section class="panel donor-panel" aria-labelledby="donors-heading">
                <div class="panel-header">
                    <div>
                        <h2 id="donors-heading" tabindex="-1">Donors</h2>
                        <?php if (!$databaseError): ?>
                            <p class="muted" id="record-count" role="status"><?= count($donors) ?> <?= count($donors) === 1 ? 'record' : 'records' ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (!$databaseError): ?>
                        <a class="button secondary" href="?export=csv"><span class="download-icon" aria-hidden="true"></span>Export CSV</a>
                    <?php endif; ?>
                </div>
                <?php if ($deleteDonor): ?>
                    <dialog id="delete-confirmation" class="confirm" aria-labelledby="confirm-heading" aria-describedby="confirm-description" open>
                        <form method="post" action="./index.php">
                            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $deleteDonor['id'] ?>">
                            <h3 id="confirm-heading">Delete donor?</h3>
                            <p id="confirm-description">Remove <strong><?= h($deleteDonor['name']) ?></strong> from the register?</p>
                            <div class="actions">
                                <a id="cancel-delete" class="button secondary" href="./index.php#donor-<?= (int) $deleteDonor['id'] ?>" autofocus>Cancel</a>
                                <button class="button danger" type="submit">Delete donor</button>
                            </div>
                        </form>
                    </dialog>
                <?php endif; ?>
                <?php if ($donors && !$editId && !$deleteDonor && !$errors && !$databaseError): ?>
                    <a class="button primary mobile-add" href="#name"><span class="plus-icon" aria-hidden="true"></span>Add donor</a>
                <?php endif; ?>
                <?php if ($donors): ?>
                    <div class="donor-search field" role="search" hidden>
                        <label for="search-name">Search by donor name</label>
                        <div class="search-controls">
                            <input type="search" id="search-name" placeholder="Enter first or last name" autocomplete="off">
                            <button type="button" class="button secondary" id="clear-search">Clear</button>
                        </div>
                    </div>
                    <p class="no-results muted" hidden>No donors found. Try a shorter name or clear the search.</p>
                    <p class="muted scroll-hint">Scroll right for phone, date, and actions.</p>
                    <div class="table-scroll" role="region" aria-label="Donor records table" tabindex="0">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Donor</th>
                                    <th scope="col">Blood group</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">Last donation</th>
                                    <th scope="col" class="row-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donors as $donor): ?>
                                    <?php $status = donationStatus($donor['last_donation'], $today); ?>
                                    <tr>
                                        <th scope="row" class="donor-name">
                                            <span class="initial" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($donor['name'], 0, 1))) ?></span>
                                            <span class="full-name"><?= h($donor['name']) ?></span>
                                            <span class="muted donor-city"><?= h($donor['city']) ?></span>
                                        </th>
                                        <td><span class="blood-tag"><?= h($donor['blood_group']) ?></span></td>
                                        <td><span class="status <?= $status === 'Eligible' ? 'eligible' : 'waiting' ?>"><?= h($status) ?></span></td>
                                        <td class="numeric"><?= h($donor['phone']) ?></td>
                                        <td class="numeric"><time datetime="<?= h($donor['last_donation']) ?>"><?= h($donor['last_donation']) ?></time></td>
                                        <td class="row-actions">
                                            <a class="row-action" id="edit-<?= (int) $donor['id'] ?>" href="?edit=<?= (int) $donor['id'] ?>#name" aria-label="Edit <?= h($donor['name']) ?>">Edit</a>
                                            <a class="row-action" id="donor-<?= (int) $donor['id'] ?>" href="?delete=<?= (int) $donor['id'] ?>#cancel-delete" aria-label="Delete <?= h($donor['name']) ?>">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif (!$databaseError): ?>
                    <div class="empty">
                        <span class="empty-icon" aria-hidden="true"></span>
                        <h3>No donors yet</h3>
                        <a class="button secondary" href="#name"><span class="plus-icon" aria-hidden="true"></span>Add first donor</a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel form-panel" aria-labelledby="form-heading">
                <div class="panel-header">
                    <div>
                        <h2 id="form-heading"><?= $editId ? 'Edit donor' : 'Add donor' ?></h2>
                        <p class="muted">All fields are required.</p>
                    </div>
                </div>
                <form id="donor-form" method="post" action="./index.php" novalidate>
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="<?= $editId ? 'update' : 'create' ?>">
                    <?php if ($editId): ?>
                        <input type="hidden" name="id" value="<?= $editId ?>">
                    <?php endif; ?>
                    <div id="error-summary" class="error-box summary" role="group" aria-labelledby="error-heading" tabindex="-1" <?= $errors ? 'autofocus' : 'hidden' ?>>
                        <h3 id="error-heading">Check the highlighted fields</h3>
                        <ul>
                            <?php foreach ($errors as $field => $message): ?>
                                <li><a href="#<?= h($field) ?>"><?= h($message) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php foreach ($fields as $field => $label): ?>
                        <?php $invalid = isset($errors[$field]); ?>
                        <div class="field<?= $field === 'name' ? ' field-name' : '' ?>">
                            <label for="<?= $field ?>"><?= h($label) ?></label>
                            <?php if ($field === 'blood_group'): ?>
                                <select id="blood_group" name="blood_group" required
                                    <?= $invalid ? 'aria-invalid="true" aria-describedby="blood_group-error"' : '' ?>>
                                    <option value="">Select blood group</option>
                                    <?php foreach (BLOOD_GROUPS as $group): ?>
                                        <option value="<?= h($group) ?>" <?= $form[$field] === $group ? 'selected' : '' ?>><?= h($group) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input id="<?= $field ?>" name="<?= $field ?>" value="<?= h($form[$field]) ?>" required
                                    <?php if ($field === 'phone'): ?>
                                        type="tel" autocomplete="tel-national" pattern="<?= h(phonePattern()) ?>"
                                        data-prefix="<?= h(PHONE_PREFIX) ?>" data-limit="<?= PHONE_LENGTH ?>"
                                    <?php elseif ($field === 'last_donation'): ?>
                                        type="date" min="<?= FIRST_DONATION_DATE ?>" max="<?= $today->format('Y-m-d') ?>"
                                    <?php else: ?>
                                        type="text" data-limit="<?= $field === 'name' ? NAME_LIMIT : CITY_LIMIT ?>"
                                        autocomplete="<?= $field === 'name' ? 'name' : 'address-level2' ?>"
                                    <?php endif; ?>
                                    <?= $invalid ? 'aria-invalid="true"' : '' ?>
                                    <?php if ($field === 'phone'): ?>
                                        aria-describedby="phone-hint<?= $invalid ? ' phone-error' : '' ?>"
                                    <?php elseif ($invalid): ?>
                                        aria-describedby="<?= $field ?>-error"
                                    <?php endif; ?>
                                    <?= $field === 'name' && $editId && !$errors ? 'autofocus' : '' ?>>
                            <?php endif; ?>
                            <?php if ($field === 'phone'): ?>
                                <p id="phone-hint" class="hint muted"><?= PHONE_LENGTH ?> digits starting with <?= h(PHONE_PREFIX) ?>, e.g. 03001234567.</p>
                            <?php endif; ?>
                            <p id="<?= $field ?>-error" class="field-error" <?= $invalid ? '' : 'hidden' ?>><?= h($errors[$field] ?? '') ?></p>
                        </div>
                    <?php endforeach; ?>
                    <div class="form-actions">
                        <button type="submit" class="button primary" <?= $databaseError ? 'disabled' : '' ?>><?php if (!$editId): ?><span class="plus-icon" aria-hidden="true"></span><?php endif; ?><?= $editId ? 'Save changes' : 'Add donor' ?></button>
                        <?php if ($editId): ?>
                            <a class="button secondary" href="./index.php#edit-<?= $editId ?>">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
