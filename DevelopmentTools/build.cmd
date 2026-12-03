@ECHO OFF
SETLOCAL
FOR /F %%E IN ('echo prompt $E ^| cmd /d /q') DO SET "escape=%%E"

CD /D "%~dp0.."
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Composer...%escape%[0m
CALL composer install --prefer-dist
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL composer validate --strict
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mOutdated:%escape%[0m
CALL composer outdated --direct

ECHO.
ECHO %escape%[36mSecurity audit:%escape%[0m
CALL composer audit
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking code syntax...%escape%[0m
CALL vendor\bin\parallel-lint.bat SourceCode Tests DevelopmentTools
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mCode Analysis...%escape%[0m
CALL vendor\bin\phpstan.phar.bat analyse --configuration=Configuration/phpstan.neon
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Quality...%escape%[0m
CALL vendor\bin\phpmd.bat analyze SourceCode Tests --ruleset Configuration/phpmd.xml --no-progress --threads=1
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mChecking Code Styles...%escape%[0m
CALL vendor\bin\phpcs.bat -sp --standard=Configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL vendor\bin\phpcs.bat -sp --standard=Configuration/ruleset.tests.xml Tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO.
ECHO %escape%[36mRunning Automated Tests...%escape%[0m
IF EXIST Tests\coverage\summary.txt DEL /Q Tests\coverage\summary.txt
SET "XDEBUG_MODE=coverage"
CALL vendor\bin\phpunit.bat --config Tests\phpunit.xml --coverage-text=Tests/coverage/summary.txt --only-summary-for-coverage-text
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
IF NOT EXIST Tests\coverage\summary.txt EXIT /B 1

ECHO.
FOR /F "tokens=2 delims=:" %%C IN ('findstr /C:"Lines:" Tests\coverage\summary.txt') DO FOR /F %%P IN ("%%C") DO ECHO %escape%[36mLine coverage: %%P%escape%[0m

ECHO.
ECHO %escape%[36mGenerating Documentation...%escape%[0m
php vendor\bin\phpdoc --setting=graphs.enabled=false --title ApiTest -d SourceCode -t Documentation --ignore "SourceCode/stubs/**"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

IF /I NOT "%~1"=="publish" EXIT /B 0

FOR /F "delims=" %%B IN ('git branch --show-current') DO SET "branch=%%B"
IF NOT "%branch%"=="main" EXIT /B 1
FOR /F "delims=" %%S IN ('git status --porcelain') DO (
    ECHO Commit all changes before publishing.
    EXIT /B 1
)

SET "version="
FOR /F "tokens=3" %%V IN ('findstr /C:"@version" SourceCode\APITester.php') DO SET "version=%%V"
IF NOT DEFINED version EXIT /B 1

ECHO Publishing v%version%...
git tag -a "v%version%" -m "Release %version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/v%version%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL gh release create "v%version%" --verify-tag --notes-file Support/releaseNotes.md
EXIT /B %ERRORLEVEL%
