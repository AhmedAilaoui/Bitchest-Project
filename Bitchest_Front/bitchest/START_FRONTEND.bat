@echo off
echo ========================================
echo   Demarrage du frontend Vue.js BitChest
echo ========================================
echo.

cd /d "%~dp0"

echo [1/2] Verification de Node.js...
node --version
if %errorlevel% neq 0 (
    echo ERREUR: Node.js n'est pas installe ou n'est pas dans le PATH
    pause
    exit /b 1
)

echo.
echo [2/2] Demarrage du serveur de developpement...
echo.
echo Le frontend va demarrer sur http://localhost:8080
echo Appuyez sur Ctrl+C pour arreter le serveur
echo.
echo ========================================
echo.

npm run serve

pause

