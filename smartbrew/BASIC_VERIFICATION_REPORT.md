# Basic verification

Checked on 13 November 2026. This is not a full test pass.

| Check | Result |
| --- | --- |
| PHP syntax on core pages | No syntax errors |
| Schema and seed | 100 customers, 23 products, 5,234 orders, 0 blank names, 0 negative loyalty balances |
| Maya baseline favorite | Product 7, Iced Caramel Latte |
| Price quote | Large iced caramel latte, oat, extra shot, caramel syrup, quantity 2 = 19,800 MMK |
| Local product images | 23 of 23 files found |
| Welcome, CSS, hero, menu over Apache | HTTP 200. Menu lists all 23 products |
| Welcome and menu in the browser | Headline, Python pill, product cards, and prices render |
| Checkout idempotency | A replay of the same key returned the same order and did not add points twice. That trial order was removed by reseeding |
| Python health | `model_loaded` true, version `sb-rf-1.0.0` |
| Live predict for Maya at 15:00 | Source `ml`, first product 7, score 0.3163 |
| Holdout vs baseline | Model top-3 0.472 versus baseline top-3 0.401 |

Not exercised here: camera QR scan on a physical device, every reward tier in the browser, and a full dashboard click-through. Those belong to the later testing phase.
