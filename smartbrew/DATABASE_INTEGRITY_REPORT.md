# Database integrity report

Live database after testing:

| Measure | Value | Result |
| --- | --- | --- |
| Customers | 100 | PASS |
| Products | 23 | PASS |
| Orders | 5,234 | PASS |
| Non-seed orders | 0 | PASS |
| Negative loyalty balances | 0 | PASS |
| Ledger sum versus latest balance | 0 mismatches | PASS |
| Confirmed sales | 33,854,700 MMK | PASS |
| Average order | 6,468 MMK (`intdiv` of the sum by the count) | PASS |

The dashboard uses those same aggregates. A date filter was not clicked in the browser. The SQL used by the dashboard was matched for the full seeded range. Filtered-chart clicking is NOT TESTED.

Loyalty on `smartbrew_db_copy` only:

- Priya, two lines (latte 5,800 + croissant 3,500), 10-point reward: discount 1,000, points earned 8, balance 173 → 171. PASS
- 25-point reward: 800 MMK. PASS
- 50-point reward: 7,000 MMK off a 7,800 MMK drink, total 800. PASS
- Replaying the checkout key did not create a second order. PASS

Restore was run with `sb_seed()` against the copy after a temporary guest was inserted. The copy returned to 100 customers and 5,234 orders. The copy database was then dropped. The live database was not restored and was not rewritten. Model file and `config/settings.json` remained in place. PASS

Product image files for all 23 products: PASS
