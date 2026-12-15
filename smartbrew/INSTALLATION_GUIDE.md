# Installation

This copy is already initialized on this PC: database `smartbrew_db`, photos, and the trained model are in place. Use the steps below on a fresh XAMPP machine.

## One-time setup

1. Install XAMPP with Apache, PHP 8.2+, and MySQL/MariaDB. Start Apache and MySQL.
2. Copy the project to `C:\xampp\htdocs\smartbrew`.
3. This machine’s `C:\xampp\htdocs\.htaccess` denies every folder. `smartbrew/.htaccess` grants this app only. Keep that line if the parent file still says `Require all denied`.
4. Copy `config/settings.example.json` to `config/settings.json` if it is missing. Default database user is XAMPP `root` with an empty password. Set `presenter_password` before a public booth.
5. Create the database and synthetic history:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\smartbrew\scripts\init.php
```

6. Install Python packages and train the model. Python 3.12 or newer is required. This PC uses Python 3.14, so the pinned scientific packages are the wheel builds that support it (`scikit-learn` 1.9.1).

```bat
C:\xampp\htdocs\smartbrew\scripts\install_python.bat
```

7. Start the prediction service (leave the window open):

```bat
C:\xampp\htdocs\smartbrew\scripts\start_ai.bat
```

The service listens only on `http://127.0.0.1:8101`.

## Each exhibition day

1. Start Apache and MySQL from the XAMPP control panel.
2. Run `scripts\start_ai.bat`.
3. Open `http://localhost/smartbrew/`. The welcome screen should say **Powered by Python AI**. If it says the service is offline, ordering still works with the PHP preference match.

No internet connection is required after the Python packages have been installed. Bootstrap, icons, Chart.js, fonts, and photos are local files.
