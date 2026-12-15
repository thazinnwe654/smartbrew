# Presenter guide

Guest screen: `http://localhost/smartbrew/`

Your screen: `http://localhost/smartbrew/presenter.php` (password `exhibit2026`). Do not leave the presenter page on the public monitor.

## Five demonstration guests

| Guest | Story | What to expect |
| --- | --- | --- |
| Alex | Morning espresso | Hot espresso drinks in the morning |
| Maya | Afternoon iced latte | Iced Caramel Latte is the usual lead |
| Jordan | Sweet drinks | Frappé and mocha |
| Sam | Low sugar | Cold brew, tea, unsweetened drinks, oat milk |
| Priya | Frequent guest | A long history and a high point balance |

Buttons on the presenter page open that guest directly. QR passes for the same five people are on that page if you want a phone or scanner in the story.

## One-minute path

1. Start on the welcome screen. Point out **Powered by Python AI**.
2. Open Maya. Read the recommendation and the reason. The score is a model score, not a guaranteed probability.
3. Choose **Order My Favorite**, or customize size, milk, or sweetness. The price updates on the product page.
4. At checkout pick **Demo Card**. Say clearly that no payment is processed.
5. Show the points earned, then open **Dashboard** from the presenter navigation. The charts read the database.
6. Create a fresh visitor with no history and show the colder suggestion.
7. Optional: stop `start_ai.bat` and refresh the suggestion. The page should say the Python service is offline and still allow an order.

## Reset versus restore

**Reset current visitor session** clears this browser’s guest and cart. Orders already saved stay in the database.

**Restore seeded dataset** asks you to type `RESTORE`. It reloads the original 100 guests and historical orders and removes orders placed during the show. It does not delete code, photos, settings, or the Python model. It can take about half a minute.

## What not to claim

- The score is not a calibrated probability.
- Preparation time is illustrative.
- Cash, card, and QR payments are labels only.
- The system does not identify anyone by face.
