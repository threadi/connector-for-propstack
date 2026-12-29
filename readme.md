# Connector for Propstack

## About

This repository provides the features for the free version of the WordPress plugin _Connector for Propstack_. The repository is used as a basis for deploying the plugin to the WordPress repository. It is not intended to run as a plugin as it is, even if that is possible for development.

## Responsive Disclosure

We take security seriously. If you notice anything that could affect security, please send us a confidential message at [security@laolaweb.com](mailto:security@laolaweb.com).

## AI / Agent Skills

This repository ships an [Agent Skill](https://agentskills.io) for AI assistants of site operators and an `AGENTS.md` for coding agents.

| File | Audience |
|---|---|
| `skills/connector-for-propstack/SKILL.md` | Assistants helping someone who runs WordPress with this plugin (setup, import, troubleshooting) |
| `AGENTS.md` | Coding agents developing this plugin - and Connector for Propstack Pro, which builds on it |

Install the skill into an agent project:

```bash
mkdir -p .agents/skills
cp -r skills/connector-for-propstack .agents/skills/
```

## Preparations

Add this in your _wp-config.php_ for development:

```
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEVELOPMENT_MODE', 'plugin' );
```

You need to install:
* composer
* npm

## Usage

After checkout go through the following steps:

### By hand

1. `composer install`
2. `npm i`
3. `npm run build`
4. after that, the plugin can be activated in WordPress.

### Using ant

1. copy _build/build.properties.dist_ to _build/build.properties_.
2. modify the build/build.properties file - note the comments in the file.
3. execute the command in _build/_: `ant init`
4. after that the plugin can be activated in WordPress

### Using Taskfile

You need [Task](https://taskfile.dev/installation/) in addition.

1. Run this command in the main directory: `task prepare`
2. after that, the plugin can be activated in WordPress.

`task --list` shows all available tasks.

## Release

### From a local environment by hand

1. `composer install`
2. `npm i`
3. `npm run build`
4. `composer test-install`
5. `composer test`
6. `vendor/bin/phpstan analyse`
7. `vendor/bin/phpcbf .`
8. `vendor/bin/phpcs .`
9. `bash bin/build-release.sh nodev`
10. `bash bin/build-release.sh collect 1.2.3` (with the new version number)
11. `bash bin/build-release.sh zip releases/connector-for-propstack_1.2.3.zip`
12. `composer install` to get the dev packages back.

All steps of the release zip are in _bin/build-release.sh_. The ant build, the Taskfile and the GitHub workflow use the same script, so they create identical zips.

### From a local environment with ant

1. increase the version number in _build/build.properties_.
2. execute the following command in _build/_: `ant build`
3. after that you will have a zip file in the release directory which could be used in WordPress to install it.

`ant release-zip` creates the zip without the checks (e.g. to compare it with the zip from GitHub).

### From a local environment with Taskfile

1. execute the following command in the main directory: `task release -- 1.2.3` - adjust the version number.
2. after that you will find the zip file _releases/connector-for-propstack_1.2.3.zip_, which could be used in WordPress to install it.

`task release-zip -- 1.2.3` creates the zip without the checks (e.g. to compare it with the zip from GitHub).

The Taskfile uses the same settings as ant: if _build/build.properties_ exists, the paths of the tools are taken from it. Environment variables (e.g. `CFPROP_COMPOSER`) take precedence. Without them the defaults are used. Like ant, the Taskfile does not run as root; set `CFPROP_ALLOW_ROOT=1` to do it anyway (e.g. in a container).

### On GitHub

1. Add a section for the new version to _changelog.md_ (it is used as text of the release).
2. Create a new tag with the new version number, e.g. `2.1.0` or `2.2.0-beta.1` (creates a pre-release).
3. The release zip will be created by a GitHub action, after the E2E tests and the smoke test have run successfully.

A test build without release can be started by hand in the GitHub actions ("Build release zip" with a version number).

## Translations

Translations are managed in the WordPress repository: https://translate.wordpress.org/projects/wp-plugins/connector-for-propstack/

For local tests I recommend using [PoEdit](https://poedit.net/) to translate texts for this plugin. But first run `npm run build` to
generate the optimized block build files.

### generate pot-file

Run in the main directory:

`wp i18n make-pot . languages/connector-for-propstack.pot --exclude=blocks/single/src/,blocks/archive/src/,blocks/broker-field/src/,blocks/description/src/,blocks/archive/src/,blocks/field/src/,blocks/filter/src/,blocks/gallery/src/,svn/`

### update translation-file

1. Open .po-file of the language in PoEdit.
2. Go to "Translate" > "Update from POT-file".
3. After this the new entries are added to the language-file.

### export translation-file

1. Open .po-file of the language in PoEdit.
2. Go to "File" > "Save".
3. Upload the generated .mo-file and the .po-file to the plugin-folder languages/

### generate json-translation-files

Run in the main directory:

`wp i18n make-json languages`

OR use ant in build/-directory: `ant json-translations`

### generate optimized PHP-file

`wp i18n make-php languages`

## Check for WordPress Coding Standards

### Initialize

`composer install`

### Run

`vendor/bin/phpcs .`

### Repair

`vendor/bin/phpcbf .`

## Check for WordPress VIP Coding Standards

Hint: this check runs against the VIP-GO platform, which is not our target for this plugin. Many warnings can be ignored.

### Run

`vendor/bin/phpcs --extensions=php --ignore=*/vendor/*,*/build/*,*/node_modules/*,*/blocks/*,*/svn/*,*/example/*,*/tests/* --standard=WordPress-VIP-Go .`

## Generate documentation

`vendor/bin/wp-documentor parse app --format=markdown --output=doc/hooks.md --prefix=cfprop_ --exclude=Support.php --exclude=Transients.php --exclude=Dependencies`

## Analyze with PHPStan

`vendor/bin/phpstan analyse`

## Check PHP compatibility

`vendor/bin/phpcs -p app --standard=PHPCompatibilityWP`

## Check with plugin "Plugin Check"

This runs the plugin check as the plugin check in the WordPress repository does on every plugin update. It should result in no errors.

Hint: do not run this in the development environment, it would also check all dependencies, which is not necessary.
Use a normal WordPress installation with an installed PCP plugin.

`wp plugin check --error-severity=7 --warning-severity=6 --include-low-severity-errors --categories=plugin_repo --format=json --slug=connector-for-propstack .`

## PHP Unit tests

### Preparation

Be sure to have run `composer install` or `composer update` before.

Then: `composer test-install`

### Run

`composer test`

## Tests with live data

`composer test` never sends a request to Propstack. `composer test-live` checks the import with the real Propstack API of an account: copy _tests/live-config.example.php_ to _tests/live-config.php_, enter the API key and run it. Read [doc/live-tests.md](doc/live-tests.md) (German: [doc/live-tests_de.md](doc/live-tests_de.md)) before the first run, especially the notes on the configuration.

## E2E tests

The E2E tests use [Playwright](https://playwright.dev/) and [WordPress Playground](https://wordpress.github.io/wordpress-playground/), which is started by Playwright itself. The Propstack API is replaced by a mock (_tests/e2e/mu-plugins_), which answers with the test data from _tests/Data_ - no Propstack account is needed.

### Preparation

1. `composer install`
2. `npm ci`
3. `npm run build`
4. `npx playwright install chromium`

### Run

`npm run test:e2e`

The tests are in _tests/e2e/specs_. The test data (objects, users, pages) is created by _tests/e2e/blueprint.json_. Optional environment variables are described in _playwright.config.ts_.

Playground uses _tmp/e2e_ in the project as its home and temp folder (e.g. for the downloaded WordPress), nothing is written outside the project. Delete this folder to start with a fresh download.
