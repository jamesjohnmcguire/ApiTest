#!/bin/bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
cd ..

if [[ ${1:-} == "release" && -z ${2:-} ]] ; then
	echo "No Version Tag Supplied for Release" >&2
	exit 1
fi

echo Checking Composer...
composer install --prefer-dist
composer validate --strict
echo Outdated:
composer outdated --direct || true

echo
echo Checking Code Syntax...
vendor/bin/parallel-lint --exclude .git --exclude vendor .

echo
echo Code Analysis...
vendor/bin/phpstan.phar analyse

echo
echo Checking Code Quality...
vendor/bin/phpmd analyze SourceCode Tests \
    --ruleset configuration/phpmd.xml \
    --no-progress --threads=1

echo
echo Checking Code Styles...
vendor/bin/phpcs -sp --standard=ruleset.xml SourceCode
vendor/bin/phpcs -sp --standard=ruleset.tests.xml Tests

echo
echo Running Automated Tests
vendor/bin/phpunit --configuration Tests/phpunit.xml

if [[ ${1:-} == "release" ]] ; then
	echo
	echo Deploying...

	releaseArchive="digitalzenworks-apitest.zip"

	if [ -f "$releaseArchive" ] ; then
		rm "$releaseArchive"
	fi

	zip -r "$releaseArchive" . -x ".git/*" -x ".vscode/*" -x "vendor/*" \
		-x "Tests/.phpunitCache/*" -x "ApiTest.code-workspace"

	gh release create "v$2" "$releaseArchive" --verify-tag \
		--notes-file Support/releaseNotes.md
	rm "$releaseArchive"
fi
