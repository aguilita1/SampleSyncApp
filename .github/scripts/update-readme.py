import re
import yaml
import subprocess
import json
from pathlib import Path

# Base path: script is two levels below repo root
repo_root = Path(__file__).resolve().parent.parent.parent

# Paths relative to repo root
composer_lock_path = repo_root / "composer.lock"
dockerfile_path = repo_root / "Dockerfile"
workflow_path = repo_root / ".github/workflows/php.yml"
readme_path = repo_root / "README.md"

# Read composer.lock for dev tool versions
def get_composer_package_version(lock_data, package_name):
    for section in ("packages", "packages-dev"):
        for pkg in lock_data.get(section, []):
            if pkg.get("name") == package_name:
                return pkg.get("version", "unknown").lstrip("v")
    return "unknown"

composer_lock = json.loads(composer_lock_path.read_text())
phpstan_ver = get_composer_package_version(composer_lock, "phpstan/phpstan")
phpunit_ver = get_composer_package_version(composer_lock, "phpunit/phpunit")
print(f"PHPStan Version: {phpstan_ver}")
print(f"PHPUnit Version: {phpunit_ver}")

# Read Dockerfile
dockerfile = dockerfile_path.read_text()

# Extract PHP image
php_image_match = re.search(r'^FROM (php:[^\s]+)-cli-alpine', dockerfile, re.MULTILINE)
php_image = php_image_match.group(1) if php_image_match else None
print(f'Found PHP image: `{php_image}`')

# Extract Composer image
composer_image_match = re.search(r'^FROM (composer:[^\s]+) AS composer', dockerfile, re.MULTILINE)
composer_image = composer_image_match.group(1) if composer_image_match else None
print(f'Found Composer image: `{composer_image}`')

# Get versions by running Docker containers
def get_php_version(image):
    result = subprocess.run(
        ["docker", "run", "--rm", image, "php", "-r", "echo PHP_VERSION;"],
        capture_output=True, text=True
    )
    return result.stdout.strip()

def get_alpine_version(image):
    result = subprocess.run(
        ["docker", "run", "--rm", image, "cat", "/etc/alpine-release"],
        capture_output=True, text=True
    )
    return result.stdout.strip()

def get_composer_version(image):
    result = subprocess.run(
        ["docker", "run", "--rm", image, "composer", "--version"],
        capture_output=True, text=True
    )
    # Output is like: Composer version 2.8.12 2023-03-12 14:38:00
    return result.stdout.strip().split()[2]

print(f'Starting docker php image to inspect')
php_ver = get_php_version(php_image) if php_image else "unknown"
print(f'PHP Version: {php_ver}')
print(f'Starting docker php image to inspect')
alpine_ver = get_alpine_version(f"{php_image}-alpine") if php_image else "unknown"
print(f'Alpine Linux Version: {alpine_ver}')
print(f'Starting docker Composer image to inspect')
composer_ver = get_composer_version(composer_image) if composer_image else "unknown"
print(f'Composer Version: {composer_ver}')

# Read workflow YAML for action versions
workflow = yaml.safe_load(workflow_path.read_text())
action_versions = {}
for job in workflow.get("jobs", {}).values():
    for step in job.get("steps", []):
        uses = step.get("uses")
        if uses and "@" in uses:
            action_name, version = uses.split("@", 1)
            action_versions[action_name] = version
            print(f"{action_name} Version: {version}")

# Update README badges
print(f'Updating README badges')
readme = readme_path.read_text()
readme = re.sub(r'!\[PHP Version\]\(.*?\)', f'![PHP Version](https://img.shields.io/badge/PHP-v{php_ver}-blue)', readme)
readme = re.sub(r'!\[Alpine Linux Version\]\(.*?\)', f'![Alpine Linux Version](https://img.shields.io/badge/Alpine_Linux-v{alpine_ver}-blue)', readme)
readme = re.sub(r'!\[Composer Version\]\(.*?\)', f'![Composer Version](https://img.shields.io/badge/Composer-v{composer_ver}-blue)', readme)

# Update bullets with GitHub Actions versions
print(f'Updating README bullets with GitHub Actions versions')
for action_name, version in action_versions.items():
    readme = re.sub(
        rf'`{re.escape(action_name)}@[^`]+`',
        f'`{action_name}@{version}`',
        readme
    )

# Update PHPStan and PHPUnit versions in README bullets
readme = re.sub(
    r'(- PHP Static Analysis `vendor/bin/phpstan`)(?: (?:\[[^\]]+\]\([^)]+\)|\([^)]+\)|v[\d.]+))?',
    rf'\1 [v{phpstan_ver}](https://github.com/phpstan/phpstan/releases)',
    readme
)
readme = re.sub(
    r'(- PHPUnit Tests with coverage `vendor/bin/phpunit`)(?: (?:\[[^\]]+\]\([^)]+\)|\([^)]+\)|v[\d.]+))?',
    rf'\1 [v{phpunit_ver}](https://github.com/sebastianbergmann/phpunit/releases)',
    readme
)


# Save updated README
readme_path.write_text(readme)