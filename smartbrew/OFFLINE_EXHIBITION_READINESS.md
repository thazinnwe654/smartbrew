# Offline exhibition readiness

| Asset | Result |
| --- | --- |
| Bootstrap CSS and JS under `assets/vendor` | PASS |
| Bootstrap Icons CSS and font files | PASS |
| Outfit and Fraunces woff2 files | PASS |
| Chart.js `chart.umd.min.js` | PASS |
| QR libraries | PASS |
| Product, hero, and mark images | PASS |
| Python packages in `python/venv` | PASS |
| Model `storage/models/smartbrew_model.joblib` | PASS |
| MySQL `smartbrew_db` on localhost | PASS |
| Application PHP, CSS, and JS requesting a remote asset at runtime | PASS | Searched project sources. Matches are license comments inside vendor files and inside the Python virtual environment, not page requests |

| Check | Result |
| --- | --- |
| Network adapter disabled during a full guest walkthrough | NOT TESTED | Local files and localhost URLs were verified. The PC’s internet connection was not switched off |
| `config/settings.json` over HTTP | PASS | HTTP 403 |
| Python bound to 127.0.0.1:8101 | PASS |

The parent `C:\xampp\htdocs\.htaccess` still denies every folder. SmartBrew’s own `.htaccess` grants this directory. That is required on this XAMPP install.
