# Importing and exporting spec tables

Tables live in **TablePress** (WP admin → TablePress). In an application, pick the table in each tab's **Table** dropdown.

## Import (TablePress → Import a Table)

| Format | Use it for | Notes |
|---|---|---|
| **CSV** (recommended) | Anything from Excel / Google Sheets | Save as "CSV UTF-8". Comma or semicolon both work. UTF-8 keeps symbols like °C and ± intact. |
| **Excel** (.xlsx / .xls) | Directly from a spreadsheet | Only the first sheet is read. Formatting is ignored, text only. |
| JSON | Re-importing a TablePress export | |
| HTML | Tables copied from a web page | Avoid for merged-header tables. |

Rules:
- **First row = table header** (dark blue row on the site).
- Every row needs the same number of columns.
- **Merged cells**: type `#colspan#` in a cell to merge it with the cell on its left, `#rowspan#` to merge with the cell above. See `table-template-merged-header.csv`. That template has **two** header rows: after importing, open the table and set *Table Options → Table Header* to **2** so the second row shows in the lighter blue.
- Import type: *Add as a new table*. To update an existing table use *Replace* and choose it.
- After importing, save the application and pick the new table in the tab's dropdown.

## Templates

Download from the **Table** column header in the application editor, or from `shcp-child/assets/table-templates/`:

- `table-template.csv` and `table-template.xlsx`: simple 4-column table.
- `table-template-merged-header.csv`: two-row header with merged cells.

## Export (TablePress → Export a Table)

CSV, JSON or HTML. CSV and JSON re-import identically (tested, including the merged-header table). HTML export of a merged-header table re-imports with the header rows in the wrong order, so use CSV.

Full editor walkthrough with screenshots: `docs/editing-applications.md` (local only).
