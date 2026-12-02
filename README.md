# Contract Management System

A complete contract management web application for internal administrative use, built with **native PHP (8.1+)**, **MySQL / MariaDB via PDO** (prepared statements only), **Bootstrap 5**, Font Awesome and Chart.js. No PHP framework and no Composer packages; the front-end libraries are bundled in `assets/vendor/`, so the app also works on an intranet without internet access.

It runs on the existing schema in [`database_schema.sql`](database_schema.sql) without renaming, removing or changing any table or column. An optional migration adds foreign keys; the app works with or without it.

## Features

| Area | What you get |
|---|---|
| **Dashboard** | Totals for persons, contracts, active, expired, expiring soon, created this year, subcontracts and workflow records. Statistics for the selected year: created and starting per month, status breakdown, active vs. expired, contracts ending per month, top contract types, and how many contracts end within 30, 60 or 90 days. Lists of recently added and modified contracts, contracts close to expiry, new persons and the latest workflow activity. Year and status filters. |
| **Persons** | Searchable, sortable, paginated list. Each row has an Actions menu: View, Edit, Delete, Print, Contracts (plus Add contract). The detail page lists all of the person's contracts, newest `pco_from` first, and their attachments. |
| **Contracts** | List with search and filters: person, status, type, institution, function, from/to date, year in force, expiring within N days, main or sub, printed. Each row's Actions menu has View, Edit, Delete, Print, Add to Batch, Person, Workflow, Details, Subcontracts, Attachments and Add subcontract. You can select several rows and add them to a batch at once. Forms are validated and show clear error messages. |
| **Contract page** | A header with reference, title, person, status, dates and all other fields. Quick actions: Edit, Print, Add Subcontract, Add Workflow, Add Detail, Manage Attachments. A tree showing parent and subcontracts at any depth. Four tabs: **Subcontracts**, **Workflow** (timeline), **Contract Details** and **Attachments**. A link can open a specific tab directly (e.g. `#tab-workflow`). |
| **Subcontracts** | A subcontract is a contract whose `pco_pco_id` points to its parent, at any depth. New subcontracts copy the person, type, institution and function from the parent. Loops in the hierarchy are rejected. Subcontracts are shown with a separate badge from main contracts. |
| **Workflow** | Create, view, edit, delete and print records, plus a printable history per contract. A state is worked out for each record: Not sent, Pending, Overdue or Returned. Global list with filters, including Overdue and Pending. |
| **Contract details** | Records are typed by `code_details`. The value field changes with the detail type (`cde_datatype`, `cde_valueslist`, `cde_defaultvalue`): a dropdown for value lists and yes/no, a date picker, a number field or a text field. The server checks values the same way. |
| **Batches** | Create, edit and delete batches. Add contracts from the list (several at once), by typing references, or from a contract's own page. Duplicates are blocked by the table's unique key, and contracts can be removed. Printable batch sheet. |
| **Attachments** | One shared component used on persons, contracts, subcontracts, workflow records, contract details and batches. Upload several files at once, then download, preview (PDF, images, text) or delete them. A global attachment list is under Reports. |
| **Reports** | Contracts by type, institution or function (per year, with a column per status), expiring contracts, ended contracts, and pending workflows. All are printable. |
| **Settings** | Add, edit and delete entries in the five lookup tables (`code_*`). Entries still in use cannot be deleted. Also shows system information (database, PHP and upload limits). |
| **Printing** | A4 print templates for persons and their contract lists, contracts and subcontracts, workflow records and histories, detail records, batches and reports. Menus and buttons are hidden, and attachments are listed by name. |

## Requirements

- PHP **8.1+** with the `pdo_mysql`, `fileinfo` and `mbstring` extensions
- MySQL **5.7+ / 8.x** or MariaDB **10.3+**
- Any web server that runs PHP (Apache, Nginx + PHP-FPM, IIS), or PHP's built-in server for local use

## Installation

1. **Copy the files** into a folder served by your web server (e.g. `/var/www/contracts`).
2. **Create the database** from the supplied schema (skip if it already exists):
   ```bash
   mysql -u root -p -e "CREATE DATABASE contracts_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
   ```bash
   mysql -u root -p contracts_db < database_schema.sql
   ```
3. **Create a database user** for the application:
   ```sql
   CREATE USER 'contracts'@'localhost' IDENTIFIED BY 'a-strong-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON contracts_db.* TO 'contracts'@'localhost';
   ```
4. **Configure the connection** (see below).
5. **Make `uploads/` writable** by the web server user:
   ```bash
   chown -R www-data:www-data uploads && chmod 750 uploads
   ```
6. *(Optional)* Add database-level foreign keys. Run the check queries in `migrations/001_optional_foreign_keys.sql` first, back up the database, then run the file.
7. Open the site in a browser. For a quick local try-out:
   ```bash
   DB_PASS=a-strong-password php -S localhost:8080
   ```

## Configuration

**Database** (`config/database.php`): you can set values in any of three ways. Environment variables take precedence:

- environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`;
- a git-ignored file `config/database.local.php` returning e.g. `['pass' => 'secret']`;
- the defaults in `config/database.php`.

**Application** (`config/app.php`, or override keys in a git-ignored `config/app.local.php`):

| Key | Default | Meaning |
|---|---|---|
| `debug` | `false` | Show exception details on error pages (or set `APP_DEBUG=1`). Never enable in production. |
| `timezone` | `UTC` | Used for "today" when working out status and expiry. Set it to your local zone. |
| `sys_user` | `admin` | Value written to the `sys_user` columns (the app has no login). |
| `date_format` / `datetime_format` | `d/m/Y` / `d/m/Y H:i` | Display formats. |
| `contract_ref_prefix` | `CT-` | Contract references are this prefix + `pco_id` padded to 5 digits (e.g. `CT-00042`). |
| `expiring_days` | `30` | The "expiring soon" window used on the dashboard. |
| `upload_dir` | `uploads/` | Where files are stored. Ideally a folder **outside** the web root. |
| `upload_max_bytes` | 20 MB | Per-file limit. PHP's `upload_max_filesize` and `post_max_size` must also allow it. |
| `upload_types` | pdf, images, Office, txt, csv, zip… | Allowed extensions and the MIME types each may contain. |

### Web server notes

Only `index.php` and `assets/` need to be reachable from the browser.

- **Apache**: the included `.htaccess` files block `config/`, `includes/`, `modules/`, `migrations/`, `uploads/` and the `.sql`, `.txt` and `.md` files (`AllowOverride All` is required).
- **Nginx**: add a rule like this:
  ```nginx
  location ~ ^/(config|includes|modules|migrations|uploads)/ { deny all; }
  location ~ \.(sql|md|txt)$ { deny all; }
  ```
- Uploaded files are only ever served through `index.php?m=attachments&a=download|preview`. Moving `upload_dir` outside the web root is the safest setup.

## Database structure summary

The schema was inspected before development. It has **no foreign keys and no status, reference or title column on contracts**, so these are handled by the application as described below.

| Table | Purpose | Key relationships (enforced by the app) |
|---|---|---|
| `tb_person` | Persons (`per_*`): names, father's name, date of birth, employee code, LDAP ID, nationality code | One person has many contracts |
| `tb_contract_person` | Contracts (`pco_*`) | `pco_per_id` → person; `pco_pco_id` → parent contract (**subcontracts, any depth**); `pco_code_institution`, `pco_code_contracttype` and `pco_code_fonction` → lookups |
| `tb_contract_details` | Extra details for a contract | `cde_pco_id` → contract; `cde_code_details` → `code_details` |
| `tb_contrat_workflow` | Workflow (sent, due and returned dates, note) | `cwo_pco_id` → contract; `cwo_code_institution` → institution |
| `tb_attachments` | **Universal attachments**, linked to any record by `att_tablename` + `att_tablekey` | Any record of `tb_person`, `tb_contract_person`, `tb_contrat_workflow`, `tb_contract_details`, `tb_batches` |
| `tb_batches`, `tb_batch_contracts` | Batches and their contracts (unique per batch and contract) | `bco_bat_id` → batch; `bco_pco_id` → contract |
| `code_institution`, `code_contracttype`, `code_fonction`, `code_details`, `code_auxiliere` | Lookup lists, edited under Settings | `code_contracttype.code_auxiliaire` → `code_auxiliere` |
| `tb_tmp_print` | Temporary print table left over from the Access application (Word templates) | Not used by the web app; rows for a contract are removed when the contract is deleted |

### How missing fields are handled (no schema changes)

- **Contract status** is worked out from the data: `canceled` (`pco_canceled = 1`), `terminated` (`pco_termination_date` ≤ today), `upcoming` (`pco_from` > today), `expired` (`pco_to` < today), otherwise `active`. **Expiring soon** means active with an end date (the termination date if earlier, otherwise `pco_to`) within the next N days.
- **Contract reference** is `CT-` plus the zero-padded `pco_id`. The **title** is the contract type, plus the institution if there is one.
- **Attachments** use the existing columns as follows:
  - `att_filepath`: the stored file name the server generated (`YYYY/MM/<32 hex>.<ext>`)
  - `att_filetype`: the detected MIME type
  - `att_descr`: the original file name
  - `att_note`: the note entered at upload
  - `att_date`: the upload time

  File size is read from disk, so no extra column is needed. Older rows whose paths point elsewhere (e.g. `C:\docs\…` from Access) are shown as "file missing" and are never opened.
- **`pco_psgens`** is shown as "PSGENS". New contracts take its default from `code_contracttype.psgens`.
- **Workflow state** is worked out: `returned` (returned date set), `overdue` (due date passed), `pending` (sent), otherwise `not sent`. Records are ordered by the sent date, falling back to the due date and then the creation date.

### Referential integrity

The application enforces it in transactions:

- A person with contracts, a contract with subcontracts, or a lookup value still in use cannot be deleted.
- Deleting a contract also removes its workflow records, detail records, batch memberships, temporary print rows and all related attachments (database rows first, then the files once the transaction commits).
- Deleting a batch keeps the contracts.

`migrations/001_optional_foreign_keys.sql` adds the same rules as MySQL foreign keys, and includes queries to find orphaned legacy rows before you apply it.

## Security

- PDO with native prepared statements for every query. Identifiers (table, column, sort) come only from server-side whitelists.
- Every page and action is checked against a whitelist in `index.php`. Changes require POST plus a per-session CSRF token. Delete actions ask for confirmation in a dialog.
- All output is escaped with `htmlspecialchars`. Chart data is embedded as escaped JSON.
- Uploads are checked for extension, real content type (`finfo`) and size. Executable and script types are never accepted. Files get random server-generated names, and paths are re-checked to stay inside the upload folder (no directory traversal). Downloads send `nosniff`, a restrictive Content-Security-Policy and the `attachment` disposition. Previews are limited to PDF, images and text.
- Redirect targets are restricted to `index.php?…` (no open redirects).
- Errors are logged with `error_log()`. Users see a generic message, never SQL or credentials (unless `debug` is on). Session cookies are `HttpOnly` and `SameSite=Lax`, and pages send `X-Frame-Options` and `nosniff` headers.
- **There is no login, as specified.** Restrict access at the network or web-server level (VPN, IP allow-list or HTTP basic auth).

## Project structure

```text
index.php                 Front controller: page whitelist, CSRF check, layout
config/                   app.php (settings), database.php (connection settings)
includes/
  bootstrap.php           Settings, session, security headers, error handler
  db.php                  PDO connection and helpers (db_all, db_one, db_insert, db_transaction…)
  functions.php           Escaping, URLs, CSRF, flash messages, formatting, shared UI pieces
  validator.php           Server-side validation
  table.php               Shared data-table code (sorting, paging, page size)
  forms.php               Bootstrap form-field helpers
  attachment_manager.php  Universal attachment manager
  header.php navigation.php footer.php print_header.php print_footer.php
  components/             Attachment panel, contract actions menu, hierarchy tree
  models/                 Database and business logic per module
modules/<module>/<action>.php   Pages: dashboard, persons, contracts, workflows, details,
                                batches, attachments, reports, settings
assets/css, assets/js, assets/images, assets/vendor (Bootstrap 5.3.3, Font Awesome 6.5.2, Chart.js 4.4.1)
uploads/                  Stored files (blocked from direct web access)
migrations/               Optional SQL migrations
database_schema.sql       Supplied schema
```

Pages are reached at `index.php?m=<module>&a=<action>&id=<id>`. Each action file sets `$pageTitle`, `$breadcrumbs` and `$pageActions`, then outputs its content. Print templates set `$layout = 'print'`.

## Testing performed

Tested on MariaDB 10.11 in strict SQL mode with `ONLY_FULL_GROUP_BY` (MySQL 8 defaults) and PHP 8.3, using the supplied schema loaded with sample data (40 persons, 115 contracts including 3-level subcontract chains, 160+ workflow records):

- Every page and print template returns 200 with no PHP notices or warnings. Unknown pages, records and lookup tables return 404.
- Create, update and delete for every module. Validation errors for: impossible dates, out-of-range numbers, end before start, unknown lookup codes, values outside a detail's value list, non-numeric values, and hierarchy loops.
- Uploading several files to every attachable record type. Rejected: `.php` files, a fake `.png`, and an unknown target table. Downloads match the originals byte for byte, and UTF-8 file names are preserved. Legacy and directory-traversal paths return 404.
- Batch add (several at once, by reference, and from a contract page), duplicate prevention, and removal.
- Delete rules: refused for a person with contracts, a contract with subcontracts, and a lookup in use. Cascading deletes leave no orphaned rows or files, including with the optional foreign keys applied.
- Security: a POST without a CSRF token gets 400, a GET to a delete action gets 405, an external redirect is replaced by an internal page, and injection attempts in sort and search have no effect.
- Dashboard figures were checked against direct SQL counts.
- In Chromium: charts render, the confirmation dialog works, tabs open from the URL, the detail value input changes with the type, there is no horizontal scrolling at phone width (390 px), and the A4 print layout and PDF output are correct.
