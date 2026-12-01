# Importing and exporting spec tables

Tables live in **TablePress** (WP admin → TablePress). In an application, pick the table in each tab's **Table** dropdown.

## Import (TablePress → Import a Table)

Only **file uploads** of these types are accepted (enforced on the server, other types show an error):

| Format | Notes |
|---|---|
| **CSV** (.csv) | Save as "CSV UTF-8". Comma or semicolon both work. UTF-8 keeps symbols like °C and ± intact. |
| **Excel** (.xlsx) | Only the first sheet is read. Formatting is ignored, text only. |

URL, server-path and pasted-text imports, ZIP, JSON, HTML and .xls are switched off.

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

CSV only. TablePress cannot export .xlsx; open the CSV in Excel and save as .xlsx if needed. CSV re-imports identically (tested, including the merged-header table).
