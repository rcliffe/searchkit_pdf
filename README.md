# SearchKit PDF Reports (searchkit_pdf)

Download the results of a SearchKit display as a PDF report, with your own
page set-up and **column widths**.

SearchKit can already download a PDF, but the columns are sized automatically
and there is no control over the page. This extension adds a PDF layout per
search display.

This is an [extension for CiviCRM](https://docs.civicrm.org/sysadmin/en/latest/customize/extensions/), licensed under [AGPL-3.0](LICENSE.txt). It requires SearchKit.

## Setting up a report

1. Go to **Administer › Customize Data and Screens › SearchKit PDF Reports**
   (`civicrm/admin/searchpdf`) and click **Add PDF layout**.
2. Choose the search display and the page options, then click **Continue**:
   - report title (defaults to the display label), text under the title, footer text;
   - paper size (A4, A3, US Letter, US Legal) and orientation;
   - font size and margins;
   - show date generated, row count and page numbers, and shade alternate rows.
3. Set the **columns**:
   - **Include**: leave a column out of the PDF without changing the display.
   - **Width %**: share of the printable page width. Leave blank to share the
     remaining space equally between blank columns. Set widths must not add up to
     more than 100%. A preview bar shows the resulting widths.
   - **Alignment**: auto, left, centre or right.

Columns are listed in the display's order. To reorder them, change the display
in SearchKit. Settings are matched to columns by field, so reordering columns or
adding new ones in SearchKit keeps your widths. New columns are included with an
automatic width.

## Downloading a report

- **From the search:** on a display with a PDF layout, **Download PDF Report**
  appears in the Actions menu. It prints the selected rows, or all rows if none
  are selected, using the display's current filters and sort order. The display
  must have actions enabled; if it allows only selected actions, add this one.
- **Direct link:** `civicrm/searchpdf/download?id=<layout id>` downloads the
  whole display. It's shown on the admin list, and can be used in a menu item or
  a dashboard tile.
- **APIv4:** `SearchPdfLayout.download` takes the same parameters as
  `SearchDisplay.download` (`savedSearch`, `display`, `filters`, `sort`, ...).
  Set `stream: false` to get the PDF back base64-encoded instead of sent to the
  browser.

## Access

Reports use SearchKit's own rules: who may run the search, its ACLs, and the
display's "bypass permissions" setting. Users only ever see rows they could see
in the display itself. Managing layouts requires "administer search_kit".

## Notes

- PDFs are rendered with dompdf, the PDF engine bundled with CiviCRM, using the
  site's dompdf settings. Very large result sets (thousands of rows) can be slow
  to render.
- Values are printed as SearchKit formats them for display (dates, money, option
  labels, rewrites). HTML in a column is printed as plain text.
- Deleting a search display deletes its PDF layout.
