# Web Engineering lab notes

## Part 5 · HTML semantics

The HTML Living Standard is WHATWG's continuously maintained definition of HTML and how browsers process it. Here, `main` marks the primary content, `form` groups data and defines its submission, and each `label for` points to a unique control `id`. Table headers with `scope` associate row and column information with cells. Consistent semantics give developers familiar markup, browsers predictable behavior such as click-to-focus labels, and assistive technology named controls and navigable structure. [WHATWG HTML Living Standard](https://html.spec.whatwg.org/multipage/forms.html#the-label-element)

## Part 6 · Validation

JavaScript checks the controls before posting and updates the summary and inline errors. A visitor can disable JavaScript or send an HTTP request directly, so PHP validates every submission before writing to MySQL. The server returns HTTP 422 on invalid input and re-renders values and errors. Each error summary link points to the relevant control. `aria-invalid` marks that control and `aria-describedby` associates its inline error and any hint. [WCAG 2.2 Error Identification](https://www.w3.org/WAI/WCAG22/Understanding/error-identification.html)

Chrome rejected a space-only name, the 11-digit phone `04001112222`, a 10-digit phone starting with 03, and tomorrow's donation date, both with and without JavaScript. Each case kept the entered values, focused the summary, and linked the error to its field. Phone errors now distinguish a wrong prefix from a wrong length. The date error asks for today or an earlier date. A direct invalid POST also returned 422.

## Part 7 · Review and results

- **Explicit labels passed.** In Chrome, inspected all five visible labels and their matching control IDs, then clicked each rendered label and checked that focus moved to its input or select. The pairs were Donor name → `name`, Blood group → `blood_group`, Phone number → `phone`, City → `city`, and Last donation date → `last_donation`.
- **Layout and scan order.** Inspected the empty and six-record views in Chrome at 1440, 768, and 390 CSS pixels. At 768 px, several demo names wrapped before the changes. Giving the donor column more width kept those names on one line, and putting paired fields side by side reduced the form from 601 to 436 px high. At 390 px, eligibility was off-screen before the change. It now appears beside blood group in the first view. The document had no horizontal overflow at any tested width. The phone view scrolled horizontally inside its labelled table region, and the Add donor shortcut moved focus to the form. [WCAG 2.2 Reflow](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html)
- **Keyboard and delete.** Tab reached the five fields in order, Edit, Delete, and the confirmation controls. The native modal put initial focus on Cancel with a visible outline and kept background controls out of its tab sequence. Enter on Cancel and Escape both returned focus to the row's Delete link and kept the donor. Tab to Delete donor and Space submitted the deletion. With JavaScript disabled, the inline confirmation also supported keyboard Cancel and returned focus to the row.
- **Colour and contrast.** Checked the new layout in Chrome at 1350 and 390 px with fictional rows. Status uses both text and colour. Ratios below were recalculated from the new CSS colour pairs using WCAG relative luminance. [WCAG contrast](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)

| Text | Foreground | Background | Ratio |
| --- | --- | --- | --- |
| Donor name | #172442 | #FFFFFF | 15.36:1 |
| Phone hint and city | #52617B | #FFFFFF | 6.26:1 |
| Inline error | #B01C45 | #FFFFFF | 6.78:1 |
| Add donor | #FFFFFF | #3647C9 | 7.24:1 |
| Eligible | #086044 | #DBF7ED | 6.70:1 |
| Waiting | #864609 | #FFF2D7 | 6.54:1 |
| Blood group and Delete link | #B01C45 | #FFEAF0 | 5.90:1 |
| Edit link | #3647C9 | #EAF0FF | 6.34:1 |

**Status and CSV.** The table and downloaded CSV showed **1 day left** at 89 days and **Eligible** at 90 days. Checked all seven headings, six records, the UTF-8 BOM, a name with commas and quotes, and the raw phone `03001234561`. Excel 2013 opened the CSV with the headings and statuses intact but treated that phone as a number, `3001234561`. Excel's text import with the Phone column set to Text retained `03001234561`.

The checks used local Apache 2.4, PHP 8.0.30 and MariaDB 10.4.32. The phone viewport was emulated in Chrome. The review did not include a physical phone or a screen reader. All fictional test records were removed.

## Viva practice

- **Change the waiting period.** Edit `ELIGIBILITY_DAYS` in [donors.php](donors.php). Both the table and CSV call `donationStatus()`. Test the new threshold and the day before it.
- **Change the phone prefix.** Edit `PHONE_PREFIX` in [donors.php](donors.php) and update the example phone in [index.php](index.php). Try one number with the old prefix and one with the new prefix. `phonePattern()` supplies the same pattern to PHP and the browser.
- **Change the waiting badge colours.** Adjust `--waiting-text` or `--waiting-fill` in [styles.css](styles.css), then measure the rendered badge text contrast again. Keep it at or above 4.5:1.
