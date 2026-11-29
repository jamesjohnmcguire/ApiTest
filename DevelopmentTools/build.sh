#!/bin/bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
cd ..

printf '\033[36mChecking Composer...\033[0m\n'
composer install --prefer-dist
composer validate --strict
printf '\033[36mOutdated:\033[0m\n'
composer outdated --direct || true

printf '\033[36mSecurity audit:\033[0m\n'
composer audit

echo
echo Checking Code Syntax...
vendor/bin/parallel-lint SourceCode Tests DevelopmentTools

echo
echo Code Analysis...
vendor/bin/phpstan.phar analyse --configuration=Configuration/phpstan.neon

echo
echo Checking Code Quality...
vendor/bin/phpmd analyze SourceCode Tests --ruleset Configuration/phpmd.xml --no-progress --threads=1

echo
echo Checking Code Styles...
vendor/bin/phpcs -sp --standard=Configuration/ruleset.xml SourceCode
vendor/bin/phpcs -sp --standard=Configuration/ruleset.tests.xml Tests

echo
echo Running Automated Tests...
rm -f Tests/coverage/summary.txt
XDEBUG_MODE=coverage vendor/bin/phpunit --configuration Tests/phpunit.xml --coverage-text=Tests/coverage/summary.txt --only-summary-for-coverage-text
test -s Tests/coverage/summary.txt
awk '/Lines:/ {sub(/.*Lines:[[:space:]]*/, ""); printf "Line coverage: %s\n", $1}' Tests/coverage/summary.txt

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
