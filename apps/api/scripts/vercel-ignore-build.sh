#!/bin/sh
# Vercel "Ignored Build Step" for the API project. It's set in the project's
# settings (Settings → Git → Ignored Build Step: sh scripts/vercel-ignore-build.sh),
# because Vercel doesn't run an ignoreCommand placed in vercel.json's services.
# Vercel runs it in apps/api. Exit 0 skips the build, exit 1 builds.
#
# Each API build stores a container image, and the Hobby plan keeps at most
# 50, so changes that don't touch apps/api (web-only pull requests) skip it.
# When in doubt, it builds.

# The last successful deployment of this branch, when there is one
base="${VERCEL_GIT_PREVIOUS_SHA:-}"

if [ -n "$base" ] && git cat-file -e "${base}^{commit}" 2>/dev/null; then
  if git diff --quiet "$base" HEAD -- .; then
    echo "No changes in apps/api since ${base}: skipping the API build."
    exit 0
  fi
  echo "apps/api changed since ${base}: building."
  exit 1
fi

# First deployment of this branch (or the last one is older than Vercel's
# shallow clone): compare with the pull request merge the branch started from,
# so every commit on it counts, not just the latest.
start="$(git log --first-parent --grep='^Merge pull request #' -n 1 --format=%H HEAD^ 2>/dev/null)"
if [ -n "$start" ] && git diff --quiet "$start" HEAD -- .; then
  echo "No changes in apps/api since ${start}, where this branch started: skipping the API build."
  exit 0
fi
echo "Building the API."
exit 1
