# Handover for the later testing phase

The guest path, seed data, model, dashboard queries, and presenter restore are implemented. Do not treat the basic verification note as acceptance.

Suggested focus when testing starts:

1. Walk Alex, Maya, Jordan, Sam, Priya, and a brand-new guest through recommend, customize, cart, reward, and checkout on the exhibition laptop and a second browser.
2. Confirm a double click on checkout does not create two orders.
3. Redeem each reward once and confirm the ledger cannot go negative.
4. Stop the Python service and confirm the offline message, then start it again.
5. Restore the dataset and confirm live orders disappear while the model file remains.
6. Check the dashboard date filter against a known order.
7. Try the camera scanner, keyboard-only use, and a narrow window.
8. Review presenter password handling before any network wider than localhost.

Startup commands for that phase:

```bat
C:\xampp\htdocs\smartbrew\scripts\start_ai.bat
```

Guest URL: `http://localhost/smartbrew/`

Presenter URL: `http://localhost/smartbrew/presenter.php`
