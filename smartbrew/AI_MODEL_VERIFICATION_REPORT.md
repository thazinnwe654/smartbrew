# AI model verification

Stored metrics in `model_versions` for `sb-rf-1.0.0` match the previous report. The model was not retrained.

| Metric | Stored | Previously reported | Result |
| --- | --- | --- | --- |
| ML top-1 | 0.186 | about 18.6% | PASS |
| ML top-3 | 0.4722 | about 47.2% | PASS |
| Baseline top-1 | 0.1558 | about 15.6% | PASS |
| Baseline top-3 | 0.4012 | about 40.1% | PASS |

Live `/health`: `status=ok`, `model_loaded=true`, algorithm `RandomForestClassifier`.

Live `/predict` at hour 14, three recommendations each, source `ml`:

| Guest | Top product id | Score |
| --- | --- | --- |
| Alex | 1 Classic Espresso | 0.2262 |
| Maya | 7 Iced Caramel Latte | 0.2936 |
| Jordan | 12 Iced White Mocha | 0.2072 |
| Sam | 13 Classic Cold Brew | 0.2665 |
| Priya | 9 Classic Cappuccino | 0.1845 |

Scores are labeled in the interface as model scores, not calibrated probabilities.

| Check | Result |
| --- | --- |
| Service up and model loaded | PASS |
| Five guests differ | PASS |
| New guest with no orders uses Python baseline | PASS |
| Invalid ids rejected | PASS |
| PHP fallback while port 8101 is down | PASS | Maya still received product 7 from `php_fallback` |
| Recovery after the service returned | PASS |
| Jordan’s top drink is a frappé | LIMITATION | The model chose Iced White Mocha. That is a sweet drink in his history’s neighborhood, not a scripted frappé. It was not overridden |

Model file: `storage/models/smartbrew_model.joblib` still present after the copy-database restore test.
