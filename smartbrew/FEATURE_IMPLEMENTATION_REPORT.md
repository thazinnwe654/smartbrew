# Feature implementation

## Guest experience

Welcome, QR or typed guest pass, new profile without email or phone, recommendation with three drinks, menu of 23 products, customization, cart, simulated checkout, confirmation, loyalty, and order history.

Money is stored as integer Myanmar kyat. Loyalty earns 1 point per 1,000 MMK through a ledger. Rewards: 10 points (1,000 MMK off), 25 points (800 MMK size credit), 50 points (up to 7,000 MMK off). A redemption cannot drive the balance below zero, and one reward is tied to one order.

## Recommendations

Python `RandomForestClassifier` (`sb-rf-1.0.0`) ranks the next product from history that already exists: hour, weekday, stated preferences, category mix, recency, and temperature mix. Guests with fewer than three past items get a preference-and-popularity baseline from the same service.

On a time-ordered holdout of 1,027 later orders, after training on the earlier 4,108:

- Model top-1: 0.186, top-3: 0.472
- Baseline top-1: 0.156, top-3: 0.401

The saved file is refit on the full history after that comparison. PHP turns explanation codes into sentences. If port 8101 is down, PHP uses its own baseline and says so.

Maya (afternoon profile) is scored toward Iced Caramel Latte by the live model.

## Data and dashboard

Seeded, repeatable with random seed 42: 100 guests, 23 products, 5,234 orders. Five demo profiles are included. Dashboard KPIs and Chart.js charts are SQL aggregates with a date filter.

## Presenter

Login, demo guest launch, new visitor, welcome reset, session reset, AI and database status, and confirmed dataset restore.

## Security choices for this booth

PDO prepared statements, CSRF on forms, HttpOnly session cookie, presenter password, QR tokens are 64 hex characters, checkout idempotency key, Python bound to localhost, and `config`, `src`, `python`, `scripts`, `sql`, and `storage` are not served.
