# Sales report use case (interactive)

## UC-R01 View Sales Report

**objective** See net sales for a period, the monthly trend, and the best and worst sellers with their responsible employees.

**event** Management reviews sales at month end or before planning the next production run.

**actors** Administrator

**pre** An administrator is signed in. Sales data are stored in the database.

**post** The report for the chosen period is shown. No data are changed.

**failure** A bad date range shows an error and falls back to the last 12 months.

### Main flow

1. Actor: Open Admin and select Sales report. System: Show the last 12 months: net, gross, and refund totals, order and return counts, pairs sold, and average order value.
2. Actor: Choose a quick period (last 12 months, year to date, this month, last month, all time) or enter dates and select Run report. System: Validate the dates and recalculate every section for the period.
3. Actor: Review net sales by month. System: Show one row per month with orders, pairs, gross, refunds, net, and a bar, plus a total row.
4. Actor: Review product popularity. System: Rank by net pairs sold, then revenue. Show the top 5, the bottom 5 active products, and a full list with responsible employees.

### Alternatives

- **A1 Invalid range** A bad date or a start after the end shows the error and the last 12 months instead.
- **A2 No sales** A period with no sales shows $0.00 totals and zero rows; no bar is drawn.
- **A3 Counting rules** Only Paid, Shipped, and Delivered orders count, by order date, at the price charged. Refunds count by return date. Net = gross minus refunds.
- **A4 Multi-entity data** One page joins orders, order_lines, returns, products, and employees.
- **A5 Role enforcement** Other roles get Access denied (403); signed-out visitors go to login.

Related: AD-R01. WF-R01 and WF-R01E. Page admin/sales-report.php.
