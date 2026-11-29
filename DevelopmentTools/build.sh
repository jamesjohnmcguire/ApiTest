#!/bin/bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
cd ..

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
vendor/bin/phpstan.phar analyse --configuration=configuration/phpstan.neon

echo
echo Checking Code Quality...
vendor/bin/phpmd analyze SourceCode Tests --ruleset configuration/phpmd.xml --no-progress --threads=1

echo
echo Checking Code Styles...
vendor/bin/phpcs -sp --standard=configuration/ruleset.xml SourceCode
vendor/bin/phpcs -sp --standard=configuration/ruleset.tests.xml Tests

echo
echo Running Automated Tests...
vendor/bin/phpunit --configuration Tests/phpunit.xml

echo
echo Generating Documentation...
vendor/bin/phpdoc --setting=graphs.enabled=false --title ApiTest -d SourceCode -t Documentation --ignore "SourceCode/stubs/**"

if [[ ${1:-} == "publish" ]] ; then
	[[ $(git branch --show-current) == "main" ]] || exit 1
	[[ -z $(git status --porcelain) ]] || exit 1
	version=$(awk '$2 == "@version" {print $3; exit}' SourceCode/APITester.php)
	[[ -n $version ]] || exit 1

	echo "Publishing v$version..."
	git tag -a "v$version" -m "Release $version"
	git push --atomic --no-follow-tags origin HEAD:refs/heads/main "refs/tags/v$version"
	gh release create "v$version" --verify-tag --notes-file Support/releaseNotes.md
	echo "WOULD HAVE: ************** Publishing v$version..."
fi
