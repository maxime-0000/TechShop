@echo off
setlocal
title TechShop - serveur local
cd /d "%~dp0" || exit /b 1
php bin/demarrer.php
if errorlevel 1 (
    echo Si PHP est introuvable, verifier la commande php -v dans PowerShell.
    pause
    exit /b 1
)
