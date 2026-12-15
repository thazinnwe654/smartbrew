# Typography change report

Body text is 15px (`0.9375rem`). Headings are no longer a single oversized `clamp` up to 4.6rem.

| Token | Size | Was |
| --- | --- | --- |
| Hero title | clamp(1.875rem, 2.6vw, 2.25rem), about 30–36px | up to 4.6rem |
| Page title `h1` | 1.75rem (28px measured) | same oversized clamp |
| Section title `h2` | 1.25rem | inherited the large display scale |
| Card / product name | 1.0625rem (17px measured) | 1.7rem |
| Body | 0.9375rem (15px) | 1.05rem |
| Secondary text, eyebrows, scores | 0.8125rem (13px) | eyebrows 0.78rem, some secondary text 0.95–1.2rem |
| Navigation and buttons | 14px, weight 600 | inherited body size, weight 650–700 |
| Loyalty point total | clamp(1.75rem, 3vw, 2.25rem) | clamp up to 5rem |
| KPI figure | 1.45rem | 1.8rem |
| Chart labels | 12px | Chart.js default |

Header bar minimum height went from 76px to 58px. Hero minimum height went from 88vh to 70vh, and 62vh under 900px. Page intro padding was reduced so titles do not push the content down.

| Check | Result |
| --- | --- |
| Page title about 1.7–1.9× body | PASS | 28 / 15 = 1.87 |
| Card title about 1.1–1.25× body | PASS | 17 / 15 = 1.13 |
| Body stays at least 14px | PASS | 15px |
| Important guest copy below 14px | LIMITATION | Eyebrows, model-score notes, and chart labels are 12–13px on purpose. Prices and drink names are larger |
