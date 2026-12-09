# Live DB upgrade — phpMyAdmin only (SSH නැති විට)

පරණ live database (`peoplesb_bestaddl_pb`) එක අළුත් app එකට ගැළපෙන්න update කරන පිළිවෙල.
SQL file 6ක්, එකින් එක phpMyAdmin → **SQL** tab එකට paste කරලා **Go**.

මේ database එකේ structure එක **base + 2024 migrations** තත්වයේ තියෙනවා (dump එකෙන් තහවුරු කරගත්තා).
පහත file ටිකෙන් කරන්නේ `2026_*` migrations 21ක් අතින් apply කරන එක.

---

## 0. කලින් කරන්න ඕන දේවල්

1. **Backup**
   phpMyAdmin → database එක select → **Export** tab → Format: SQL → **Go**.
   File එක safe තැනක තියන්න. `ALTER TABLE` undo කරන්න **බැරි** නිසා, ප්‍රශ්නයක් ආවොත් ආපස්සට යන්න තියෙන එකම පාර මේකයි.

2. **වෙලාව** — orders අඩු වෙලාවක් තෝරන්න (රෑ). Step 3 එකේදී products/carts වල price/qty values rewrite වෙනවා.

3. app එකේ `.env` එකේ `DB_*` values live DB එකට හරියට දාලා තියෙනවද බලන්න. (App එක upload කරන එක මේ පිළිවෙලට කලින් හෝ පස්සේ — දෙකම හරි. නමුත් site එක live කරන්න කලින් මේ 6 ඉවර කරන්න.)

---

## පිළිවෙල

| # | File | කරන්නේ | ප්‍රතිඵලය |
|---|---|---|---|
| 1 | `01-schema-a.sql` | අළුත් tables / columns / indexes / FKs | කොළ පාට success messages |
| 2 | `02-validate.sql` | price/qty data පරීක්ෂාව (කියවනවා විතරයි) | **result sets 3ම හිස් විය යුතුයි** |
| 3 | `03-schema-b.sql` | type conversions + ඉතුරු schema + `migrations` rows | කොළ පාට success messages |
| 4 | `04-check.sql` | backfill වෙන්නේ නැති rows report (කියවනවා විතරයි) | හිස් නම් 100% clean |
| 5 | `05-backfill.sql` | අළුත් id columns පරණ string columns වලින් පුරවනවා | "x rows affected" |
| 6 | `06-verify.sql` | ඉතුරු NULL ගණන් (කියවනවා විතරයි) | step 4 ට ගැළපෙන්න ඕන |
| 7 | `07-optional-align.sql` | **optional** — පරණ column sizes 5ක් migrations වලට ගළපනවා | කොළ පාට success messages |

### phpMyAdmin වල කරන විදිහ

1. වම් පැත්තෙන් `peoplesb_bestaddl_pb` database එක **click** කරන්න (table එකක් නෙවෙයි — database එකම).
2. උඩින් **SQL** tab.
3. File එකේ **මුළු අන්තර්ගතයම** copy කරලා text box එකට paste කරන්න (`--` comments ත් එක්කම — ඒවා අවුලක් නෑ).
4. **Go**.
5. Error එකක් ආවොත් **එතනින් නවතින්න** — ඉදිරියට යන්න එපා. Error message එක මට එවන්න.

> phpMyAdmin වල "Rows: 0" / "MySQL returned an empty result set" කියන්නේ **හිස්** කියන එකයි — step 2 සහ 4 වලදී අපට ඕන ඒකයි.

> **මේ 6 test කරලා තියෙනවා.** ඔබේ dump එකෙන් local MySQL එකේ database එකක් හදලා,
> sample data (duplicate branch_code, නැති route, `n/a` price, ambiguous log user
> වගේ වැරදි data ත් එක්ක) දාලා, 6ම run කළා. ඊට පස්සේ `php artisan migrate`
> වලින් මුල ඉඳන් හදපු database එකක structure එකත් එක්ක diff කළා — **ප්‍රතිඵලය
> එක හා සමානයි** (step 7 එකත් run කළාට පස්සේ). Price/qty values, `remarke` →
> `remark` copy එක, `Both` → `All` වෙනස, FK links සේරම හරියට වැඩ කළා.

---

## `#1052 - Column 'created_at' in ORDER BY is ambiguous` ආවොත්

මේක **SQL එකේ වැරැද්දක් නෙවෙයි** — phpMyAdmin එකේ *Remember sorting* feature එක නිසා.
කලින් table එකක් browse කරද්දී column heading එකක් click කරලා sort කළා නම්, phpMyAdmin ඒ
sort එක ඊළඟ queries වලටත් තනියම ``ORDER BY `created_at``` කියලා එකතු කරනවා. Table දෙකක්
join වෙන query එකක `created_at` දෙකක් තියෙන නිසා MySQL එක "ambiguous" කියනවා.

**දැන් හදලා තියෙනවා** — `02`, `04`, `06` files වල හැම query එකකටම explicit `ORDER BY`
එකක් දාලා, ඒ නිසා phpMyAdmin එකට තමන්ගේ එක එකතු කරන්න ඉඩක් නෑ. අළුත් files ටික
ආයෙත් paste කරලා run කරන්න.

ඒ error එක **read-only query එකක** නිසා database එකට කිසිම වෙනසක් වෙලා නෑ.
(Error එකකින් phpMyAdmin නවතින නිසා, ඒ file එකේ ඉතුරු queries run වෙලා නෑ —
ආයෙත් මුල ඉඳන් run කරන්න.)

---

## Step 2 එකේ rows ආවොත් (නිතර වෙන එක)

Step 2 එකෙන් පෙන්වන්නේ `DECIMAL` වලට හරවද්දී කැඩෙන values. උදා: හිස් string, `-`, `n/a`, අකුරු, decimal places 3ක්, හෝ `99,999,999.99` ට වැඩි අංකයක්.

1. Result එකේ `col` (මොන table/column ද) සහ `id` බලන්න.
2. phpMyAdmin → ඒ table එක → **Search** tab → `id` එකෙන් හොයලා → **Edit** → හරි අංකය දාන්න (නැත්තං `0`).
3. හදලා ඉවර වුණාම **ආයෙත් `02-validate.sql` run කරන්න**. 3ම හිස් වෙනකම් step 3 එකට යන්න එපා.

---

## Step 4 එකේ rows ආවොත්

මේවා **error නෙවෙයි**. අළුත් id columns සේරම nullable, app එක තවම පරණ string columns කියවනවා — ඒ නිසා site එක වැඩ කරනවා.

ඒත් මේ දෙක **step 5 ට කලින් හදන එක හොඳයි**:

- **B2b** — `shops.branch_code` එකක් shop දෙකකට තියෙනවා
- **B3b** — `routes.name` එකක් route දෙකකට තියෙනවා

මේවා තියෙනවා නම් backfill එක ඒ දෙකෙන් එකක් අහම්බෙන් තෝරනවා. Duplicate එක rename කරලා හදන්න.

**B4** (logs) එකේ "matching_users 0 / 2+" rows තියෙන්න පුළුවන් — පරණ logs වල user නම string එකක් විදිහට තියෙන නිසා. ඒවා NULL විදිහටම තියෙනවා, ඒක හරි. Logs කියවන එකට බාධාවක් නෑ.

---

## Step 7 — optional (කරන්නම ඕන නෑ)

Step 1–6 ඉවර වුණාට පස්සේ structure එක `php artisan migrate` හදන එකට **හරියටම** සමානයි,
මේ columns 5ක් හැර. මේවා **මේ upgrade එකට සම්බන්ධ නෑ** — කලින්ම live server එකේ
අතින් වෙනස් කරලා තියෙන, migration files වලට කවදාවත් නොගැළපුණ ඒවා:

| Column | දැන් live | Migrations වල |
|---|---|---|
| `shops.sinhala_name` | varchar(50) | varchar(255) |
| `product_categories.main_category` | varchar(50) | varchar(255) |
| `reps.access` | varchar(20) | varchar(255) |
| `routes.time` | varchar(50) | varchar(255) |
| `users.email` | NOT NULL | NULL ඉඩ දෙනවා |

ඇත්තටම ප්‍රශ්නයක් වෙන්න පුළුවන් එක **`shops.sinhala_name varchar(50)`** විතරයි —
අකුරු 50ට වැඩි සිංහල කඩේ නමක් save කරද්දී කැපෙනවා/reject වෙනවා (form එක 255 දක්වා ඉඩ දෙනවා).
අනිත් ඒවා දැන් පාවිච්චි කරන values වලට ප්‍රමාණවත්.

සේරම **widening** changes — data නැති වෙන්නේ නෑ. ඕන නම් `07-optional-align.sql` run කරන්න.

---

## Troubleshooting

### `#1146 - Table '....LOGS' doesn't exist` (step 5)

phpMyAdmin එකේ **Format** button එක ඔබලා තියෙනවා නම් (නැත්තං editor එක keywords
uppercase කරනවා නම්), `logs` කියන table නම `LOGS` බවට පත් වෙනවා. Linux server එකේ
table නම් **case-sensitive** නිසා `LOGS` කියලා එකක් නෑ — ඒකයි error එක.

**හදලා තියෙනවා:** දැන් file වල හැම table නමක්ම backtick (`` `logs` ``) ඇතුළේ
තියෙනවා, ඒ නිසා Format ඔබපුවත් නම වෙනස් වෙන්නේ නෑ. **අළුත් `05-backfill.sql`
එක ආයෙත් paste කරලා Go කරන්න.**

> **Format button එක ඔබන්න එපා.** File එක කෙළින්ම paste කරලා **Go** විතරක් ඔබන්න.

Error එකකින් නැවතුණු step එකක් **ආයෙත් run කරන එක safe** — UPDATE සේරම
`WHERE ... IS NULL` කියන condition එකත් එක්ක නිසා, දැනටමත් පිරුණ rows ආයෙත්
වෙනස් වෙන්නේ නෑ. Step 5 එක කීප වතාවක් run කළත් අවුලක් නෑ.

### Step 5 මැදදි error එකක් ආවොත් data එකට මොකද වුණේ?

File එක `START TRANSACTION` වලින් පටන් අරන් `COMMIT` වලින් ඉවර වෙනවා. මැදදි
error එකක් ආවොත් `COMMIT` එකට යන්නේ නෑ, ඒ නිසා ඒ වෙනකම් කරපු වෙනස්කම් rollback
වෙනවා — database එක error එකට කලින් තිබුණ විදිහටම තියෙනවා. Fix කරලා මුල ඉඳන්
ආයෙත් run කරන්න.

---

## 6ම ඉවර වුණාට පස්සේ — site එකේ කරන්න ඕන දේවල්

මේවා SQL වලින් වෙන්නේ නෑ, UI එකෙන් කරන්න ඕන:

1. **Login කරලා test කරන්න**
   - Shop එකකින් order එකක් දාන්න
   - Order Admin → order list + report එකක් බලන්න
   - Profile → email එකක් වෙනස් කරන්න (`email_verified_at` fix එක වැඩ කරනවද බලන්න)

2. **Beverage order time** — Order Admin → order times list එකේ `Beverage` තියෙනවද බලන්න.
   නැත්තං එකතු කරන්න. (SQL වලින් ඕන නම්:
   `INSERT INTO order_times (name, created_at, updated_at) VALUES ('Beverage', NOW(), NOW());`)

3. **Shops වලට beverage route** — Order Admin → shops → beverage route එක assign කරන්න.
   මේක automatic වෙන්නේ නෑ; assign කරන්නේ නැති shops beverage report එකේ පෙන්නන්නේ නෑ.

4. **Google Sheets export** — පාවිච්චි කරනවා නම් Order Admin settings එකෙන් spreadsheet ID / credentials path දාන්න. (අළුත් `settings` table එක ඒකට.)

---

## මේ folder එකේ file ටික කොහෙන්ද ආවේ

`docs/live-db-upgrade.sql` (schema) සහ `docs/live-db-backfill.sql` (validation + backfill)
කියන මුල් file දෙක, phpMyAdmin වල පිළිවෙලට run කරන්න පහසු විදිහට කැබලි 6කට කපලා තියෙනවා.
අන්තර්ගතය එකම දේ — ඒ file දෙකේ comments වල මොකද වෙන්නේ කියලා විස්තරත් තියෙනවා.

SSH/terminal එකක් පස්සේ හම්බ වුණොත්, මේ 6 වෙනුවට command දෙකක් විතරයි ඕන:
`php artisan migrate --force` සහ `php artisan phase1:backfill`.
