# Final system test report

Date: 13 November 2026. Live database `smartbrew_db` was read for checks. Orders and reward redemptions were created only in `smartbrew_db_copy`, which was dropped afterward. The live database ended at 100 customers, 5,234 orders, and 0 non-seed orders.

| Check | Result | Evidence |
| --- | --- | --- |
| Seed counts | PASS | 100 customers, 23 products, 5,234 orders |
| Five demo guests | PASS | Alex, Maya, Jordan, Sam, Priya |
| Manual token, Alex and Maya | PASS | Two browser sessions. Each recommendation page greeted only that guest |
| Invalid token | PASS | Unknown 64-hex token returned HTTP 302 back to identification, not a profile |
| Session isolation | PASS | Alex’s session did not contain Maya’s name, and the reverse |
| Presenter login | PASS | Wrong password showed the rejection message. `exhibit2026` opened the guest-story controls |
| Dashboard without login | PASS | HTTP 302 to `presenter.php` |
| Cold-start registration | PASS | New guest “Booth Test” received the Python preference baseline. The row was deleted afterward |
| Five ML recommendations | PASS | Distinct top products: Alex 1, Maya 7, Jordan 12, Sam 13, Priya 9. Each response had 3 items and source `ml` |
| Unknown customer API | PASS | Customer 99999 returned HTTP 404. Customer 0 returned HTTP 422 |
| Incompatible iced espresso | PASS | Quote rejected: temperature is not served |
| Price quote | PASS | Large iced caramel latte, oat, extra shot, caramel syrup, quantity 2 = 19,800 MMK |
| Multi-item checkout and 10-point reward | PASS | On the copy: discount 1,000 MMK, 8 points earned, balance 173 to 171. Replay of the same key returned the same order |
| 25-point size credit | PASS | Discount 800 MMK |
| 50-point free-drink cap | PASS | Discount 7,000 MMK on a 7,800 MMK frappé line, total 800 MMK |
| Negative balances | PASS | 0 rows on the live ledger and on the copy after redemptions |
| PHP fallback | PASS | With port 8101 stopped, Maya’s suggestion source was `php_fallback`, top product 7 |
| Python recovery | PASS | Service came back. Health reported `sb-rf-1.0.0` loaded |
| Camera QR scan | NOT TESTED | No physical camera was used. Manual entry was tested |
| Dashboard charts on screen | NOT TESTED | Totals were checked in SQL, not by clicking the chart page |
| 1920×1080 and 768px screenshots | NOT TESTED | 1366×768 and 390×844 were inspected |

Commands included `scripts/exhibition_check.php`, HTTP calls to `/predict` and `/health`, and browser sessions against `identify.php`, `recommend.php`, `register.php`, `presenter.php`, and `dashboard.php`.
