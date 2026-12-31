#!/bin/sh
set -e

clean() {
    rm -rf server/vendor android/target desktop/target
}

check_server() {
    echo "Checking server formatting..."
    if [ ! -d vendor ]; then
        composer install --no-interaction --prefer-dist --optimize-autoloader
    fi
    if [ ! -f .env ]; then
        cp .env.example .env
        php artisan key:generate
    fi
    ./vendor/bin/pint --test
    ./vendor/bin/phpstan analyse --memory-limit=2G
    php artisan test
}

check_android() {
    echo "Checking Android formatting..."
    find src -name '*.java' -exec clang-format --dry-run --Werror {} +
}

check() {
    (cd server; check_server)
    (cd android; check_android)
}

# The version of an app from its bob.toml or Cargo.toml
version() {
    cat "$1"/bob.toml "$1"/Cargo.toml 2>/dev/null | sed -n 's/^version = "\(.*\)"/\1/p' | head -1
}

# The changelog section of the current version of an app
release_notes() {
    awk -v header="## [$(version "$1")]" '
        index($0, header) == 1 { found = 1; next }
        found && /^(## )?\[/ { exit }
        found { print }
    ' "$1/CHANGELOG.md" | sed '/./,$!d'
}

# The release notes without headings, as many whole lines as Google Play shows (500 characters)
play_release_notes() {
    release_notes "$1" | awk '
        /^#/ || !NF { next }
        { length_with_line = (notes == "" ? 0 : length(notes) + 1) + length($0) }
        length_with_line > 500 { exit }
        { notes = (notes == "" ? $0 : notes "\n" $0) }
        END { print notes }
    '
}

case "${1:-check}" in
    clean)
        clean
        ;;
    check)
        check
        ;;
    version)
        version "$2"
        ;;
    release-notes)
        release_notes "$2"
        ;;
    play-release-notes)
        play_release_notes "$2"
        ;;
    *)
        echo "Usage: $0 {clean|check|version <app>|release-notes <app>|play-release-notes <app>}"
        exit 1
        ;;
esac
