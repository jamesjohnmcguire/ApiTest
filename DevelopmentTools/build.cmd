@ECHO OFF
SETLOCAL

CD /D "%~dp0.."
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

IF /I "%~1"=="release" IF "%~2"=="" GOTO missingVersion

ECHO Checking Composer...
CALL composer install --prefer-dist
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL composer validate --strict
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
ECHO Outdated:
CALL composer outdated --direct

ECHO .
ECHO Checking code syntax...
CALL vendor/bin/parallel-lint --exclude .git --exclude Support ^
    --exclude vendor .
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Code Analysis...
CALL vendor\bin\phpstan.phar.bat analyse
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Checking Code Quality...
CALL vendor\bin\phpmd.bat analyze SourceCode Tests ^
    --ruleset configuration/phpmd.xml ^
    --no-progress --threads=1
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO .
ECHO Checking Code Styles...
CALL vendor\bin\phpcs.bat -sp --standard=ruleset.xml SourceCode
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%
CALL vendor\bin\phpcs.bat -sp --standard=ruleset.tests.xml Tests
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

ECHO Running Automated Tests
CALL vendor\bin\phpunit.bat --config Tests\phpunit.xml
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

IF /I NOT "%~1"=="release" EXIT /B 0

ECHO Deploying...
SET "releaseArchive=digitalzenworks-apitest.zip"
IF EXIST "%releaseArchive%" DEL /Q "%releaseArchive%"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

CALL zip -r "%releaseArchive%" . -x ".git/*" -x ".vscode/*" -x "vendor/*" ^
    -x "Tests/.phpunitCache/*" -x "ApiTest.code-workspace"
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

CALL gh release create "v%~2" "%releaseArchive%" --verify-tag ^
    --notes-file Support/releaseNotes.md
IF ERRORLEVEL 1 EXIT /B %ERRORLEVEL%

DEL /Q "%releaseArchive%"
EXIT /B %ERRORLEVEL%

:missingVersion
ECHO No Version Tag Supplied for Release
EXIT /B 1
