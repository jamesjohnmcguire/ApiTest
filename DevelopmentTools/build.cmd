@ECHO OFF
SETLOCAL
FOR /F %%E IN ('echo prompt $E ^| cmd /d /q') DO SET "escape=%%E"

CD /D "%~dp0.."
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO %escape%[36mChecking Composer...%escape%[0m
CALL composer install --prefer-dist
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL composer validate --strict
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO %escape%[36mOutdated:%escape%[0m
CALL composer outdated --direct

ECHO %escape%[36mSecurity audit:%escape%[0m
CALL composer audit
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Checking code syntax...
CALL vendor\bin\parallel-lint.bat SourceCode Tests DevelopmentTools
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Code Analysis...
CALL vendor\bin\phpstan.phar.bat analyse --configuration=configuration/phpstan.neon
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Checking Code Quality...
CALL vendor\bin\phpmd.bat analyze SourceCode Tests --ruleset configuration/phpmd.xml --no-progress --threads=1
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Checking Code Styles...
CALL vendor\bin\phpcs.bat -sp --standard=configuration/ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL vendor\bin\phpcs.bat -sp --standard=configuration/ruleset.tests.xml Tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Running Automated Tests
CALL vendor\bin\phpunit.bat --config Tests\phpunit.xml
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Generating Documentation...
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
