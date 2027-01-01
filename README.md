# Blood Donor Register

A single-page PHP and MySQL register for adding, editing, deleting, and exporting donor records. The interface uses local CSS, vanilla JavaScript, and system fonts.

## Run with XAMPP

1. Place the project folder at `htdocs/blood-donor-register` in your XAMPP installation.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open [phpMyAdmin](http://localhost/phpmyadmin/), select **Import**, and import [database.sql](database.sql). It creates the `blood_donor_register` database and the empty `donors` table.
4. Open [Blood Donor Register](http://localhost/blood-donor-register/).

The defaults match a local XAMPP installation with PHP 8.0+, `pdo_mysql`, `mbstring`, and root access on `127.0.0.1:3306` with an empty password. If your installation differs, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, or `DB_PASSWORD` in the PHP environment, or adjust the defaults in [donors.php](donors.php). The register uses `Asia/Karachi` for calendar dates. Set `APP_TIMEZONE` in the PHP environment if your lab uses a different timezone. The server supplies the current local date to the native date control.

## Demo with fictional donors

1. On a fresh install, verify **No donors yet**. Add the following records using dates relative to the register's current day.

   | Donor name | Blood group | Phone | City | Last donation | Expected status |
   | --- | --- | --- | --- | --- | --- |
   | Amina Demo | O+ | 03001234567 | Lahore | 90 days ago | Eligible |
   | Bilal Demo | AB- | 03111234567 | Karachi | 89 days ago | 1 day left |
   | Noor Demo | A+ | 03221234567 | Islamabad | Today | 90 days left |

2. Edit Amina Demo, check that all fields are prefilled, change the city to Multan, and save. Reopen Edit and use **Cancel** to return to the row.
3. Select **Delete** for Noor Demo, check the name in the confirmation, and cancel. Repeat and confirm with **Delete donor**. Check the record count and the success message.
4. Submit a space-only name, the 11-digit phone `04001112222`, and tomorrow's date. Tab through the summary and use a link to move to its field. Try a 10-digit number starting with 03 to see the length-specific message. Repeat with JavaScript disabled to see PHP return the same errors.
5. Select **Export CSV**. Open the file in a text editor to check the heading row, the complete list, and the initial zero in each phone. Excel 2013 dropped the zero when opening the CSV directly. In its **Data → From Text** wizard, choose UTF-8 and comma-delimited, select the **Phone** column, then choose **Text** for its format. In newer Excel, use **Data → From Text/CSV → Transform Data** and set **Phone** to **Text** before loading. Remove any automatic **Changed Type** step first so Excel still has the original phone text.
6. At a narrow viewport, select **Add donor** to focus the name field. Tab to the labelled table region and use the arrow keys to scroll to the actions.

## Request flow

The form uses native controls and [app.js](app.js) gives immediate feedback. A valid submission goes to [index.php](index.php) via POST. PHP checks the session token and validates the fields in [donors.php](donors.php), then uses a PDO prepared statement to write to MySQL. After a successful change, PHP redirects to a fresh view, reads the rows, escapes the rendered values, and displays a result message. The table and CSV both call `donationStatus()`.

See [notes.md](notes.md) for lab parts 5–7 and viva practice. For submission, package the project files as **`<student-id>.zip`**, replacing `<student-id>` with your actual ID.
