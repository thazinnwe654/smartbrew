# Known limitations

- This is an exhibition prototype. It is not a production point of sale.
- Model scores are vote shares. They are not calibrated probabilities. Top-1 accuracy on the holdout is about 19 percent across 22 drink classes. The model is slightly ahead of the popularity-and-preference baseline, which is an honest result for this synthetic history.
- Some product photos are shared by drinks in the same family (both frappés use one photograph, both cappuccinos use one). Every product has a local image. Photos are original generated images for this project, not a commercial photo library.
- The QR camera needs browser permission and a camera. Typed codes and the presenter buttons do not.
- Payments do not move money. Preparation minutes are illustrative.
- Loyalty size upgrade is an 800 MMK credit, not a physical cup change in the kitchen.
- Restore replaces live exhibition orders. It does not back them up first.
- The parent `htdocs/.htaccess` on this XAMPP install denies all directories. SmartBrew grants itself. Another machine without that parent rule does not need a change.
- Python 3.14 cannot install the older scikit-learn 1.6 wheels. This project uses scikit-learn 1.9.1, pandas 3.1.1, and current FastAPI builds.
- The Python window must stay open during the show. There is no Windows service wrapper.
- Comprehensive security, performance, and acceptance testing was intentionally deferred.
