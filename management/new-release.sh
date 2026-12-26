#!/usr/bin/env bash
set -euo pipefail

version_pattern='^[0-9]+\.[0-9]+\.[0-9]+$'
if [[ $# -ne 2 || ! ${1:-} =~ $version_pattern || ! ${2:-} =~ $version_pattern ]]; then
    printf 'Usage: bash %s OLD_VERSION NEW_VERSION\n' "$0" >&2
    exit 1
fi

old_version=$1
new_version=$2
releases=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../releases" && pwd)
source_dir="$releases/k$old_version"
destination="$releases/k$new_version"
system_info=app/Constants/SystemInfo.php
ignore_file="$releases/.gitignore"
ignore_rule="/k$old_version/*"

if [[ -e $destination || -L $destination ]]; then
    printf 'Destination already exists: %s\n' "$destination" >&2
    exit 1
fi

if ! grep -Fq -- "const VERSION = '$old_version';" "$source_dir/$system_info"; then
    printf 'Expected VERSION %s in %s/%s\n' "$old_version" "$source_dir" "$system_info" >&2
    exit 1
fi

mkdir -- "$destination"
cp -a -- "$source_dir/." "$destination/"
escaped_version=${old_version//./\\.}
updated_info=$(mktemp)
trap 'rm -f -- "$updated_info"' EXIT
sed "s/const VERSION = '$escaped_version';/const VERSION = '$new_version';/g" \
    "$source_dir/$system_info" > "$updated_info"
cat -- "$updated_info" > "$destination/$system_info"

if [[ ! -f $ignore_file ]] || ! tr -d '\r' < "$ignore_file" | grep -Fx -- "$ignore_rule" >/dev/null; then
    if [[ -s $ignore_file && $(tail -c 1 -- "$ignore_file" | wc -l) -eq 0 ]]; then
        printf '\n' >> "$ignore_file"
    fi
    printf '%s\n' "$ignore_rule" >> "$ignore_file"
fi

printf 'Created %s\n' "$destination"
