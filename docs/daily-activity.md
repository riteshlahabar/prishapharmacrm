# Daily activity report        Status: ✅ done

`/reports/daily-activity?date=YYYY-MM-DD&user_id=` — today when no date.

- **No `user_id`**: every active MR and telecaller with the day's visits or
  calls, clients, converted and sale. Sortable, 20 a page.
- **An MR**: check-in/out with map links, hours, then each visit by in-time
  (one without an in-time goes last): place, purpose, products, amount,
  notes, photo link.
- **Total Visits / Total Calls**, after Client: this person's visits or calls
  to that client up to and including the day viewed, never a colleague's.
- **A telecaller**: first and last call (they have no check-in), each call,
  then messages sent to MRs.

## Rules
- Whom a viewer may open is `DailyActivityService::people`: an admin anyone
  active, a telecaller **only themselves**. Anyone else is a **404**.
- A person's day is shown whole, never paged: it is bounded, and a cut list
  would read as a day that ended early.
- The list row and the day's totals come from the same methods, so they
  cannot disagree. Sale is boxes × quoted cost, as `sales_amount`.
- Times are stored as IST clock times (`config/app.php`), so a date filter is
  already the Indian day.
- Bad `date` / `user_id` redirects to the clean report with the message on
  the field — not `back()`, which on a GET can be the same bad URL.

## Downloads
`/reports/daily-activity/export?format=csv|xlsx|xls`, same query, needs
`reports.export`. One line per thing done; the list exports every row.
Figures are passed to `SheetWriter` as text: `SpreadsheetFile` leaves an
integer 0 out of an Excel cell; digits still land there as a number.

## Code
`app/Modules/Reports/`: `DailyActivityController`, `DailyActivityRequest`,
`Services/DailyActivity{Service,Exporter}`, `Support/DailyActivitySheet`,
`Resources/Views/daily/`. Its routes sit before `{report}`.
