# Defect and fix log

No functional defect was confirmed in ordering, loyalty, identification, fallback, or dashboard totals.

| Item | Severity | Result | What changed |
| --- | --- | --- | --- |
| Page and card headings were far larger than body text | Presentation | FIXED | Typography tokens in `assets/css/app.css` |
| Loyalty point total used a display size up to 5rem | Presentation | FIXED | Capped near 2.25rem |
| Chart labels used the library default | Presentation | FIXED | `Chart.defaults.font.size = 12` |
| README printed the presenter password on the first screen of the project notes | Low | FIXED | README now points to the presenter guide and `config/settings.json` |
| Guest identification, checkout, rewards, fallback | — | NO DEFECT FOUND | No code change |

Checkout idempotency was already fixed during the initial build (the key is checked before the empty-cart guard). That behavior passed again on the database copy.
