@echo off
setlocal
cd /d "%~dp0\..\python"
py -3 -m venv venv
call venv\Scripts\activate
python -m pip install --upgrade pip
python -m pip install -r requirements.txt
python train_model.py
echo Model training finished.
