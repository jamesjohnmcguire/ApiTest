# Documentation
	https://jamesjohnmcguire.github.io/ApiTest/

# Release Process

Run `DevelopmentTools\build.cmd` from CMD or `bash DevelopmentTools/build.sh` from Git Bash for local checks and tests. Append `publish` to run the same checks, push the version tag, and create the GitHub release.

Before publishing, update the version annotations and `Support/releaseNotes.md`, then commit on `main`. The version comes from `SourceCode/APITester.php`. Authenticate Git and GitHub CLI in that terminal, and enable GitHub auto-sync on Packagist.
