# Final acceptance report

SmartBrew AI is ready for a local college exhibition booth, with the limitations below. It is not a production point of sale.

| Criterion | Result |
| --- | --- |
| Identify a returning guest and keep two guests apart | PASS |
| Register a new guest and show a cold-start suggestion | PASS |
| Python recommendations for Alex, Maya, Jordan, Sam, and Priya | PASS |
| PHP fallback when Python is stopped, then recovery | PASS |
| Customize, price, simulated checkout, and loyalty math | PASS | Exercised on a disposable database copy |
| Dashboard totals match the database | PASS |
| Seeded customers, orders, and images intact | PASS |
| Presenter login and blocked dashboard | PASS |
| Dataset restore on a copy, live data untouched | PASS |
| Local assets, no runtime CDN | PASS |
| Headings reduced; body text 15px | PASS |
| Critical functional defects remaining | None found |
| Camera scan, dashboard chart screen, internet unplugged, 1920 and 768 screenshots | NOT TESTED |

## Limitations

- Model scores are not calibrated probabilities. Holdout top-1 remains 18.6 percent.
- Some drinks share a photograph with another item in the same family.
- The presenter password is still the local booth password in `DEMO_PRESENTER_GUIDE.md` and `config/settings.json`. It is not printed on the guest screen. Change it before the machine is reachable beyond localhost.
- Payments are simulated. Preparation time is illustrative.

## Startup

1. Start Apache and MySQL in XAMPP.
2. Run `C:\xampp\htdocs\smartbrew\scripts\start_ai.bat` and leave the window open.
3. Guest screen: `http://localhost/smartbrew/`
4. Presenter screen: `http://localhost/smartbrew/presenter.php`
