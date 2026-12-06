# Releasing

Follow this guide to release a new version of CsvTable. It's for maintainers with write access to the repository. To change the code, follow [`CONTRIBUTING.md`](CONTRIBUTING.md).

## What a release publishes

A release publishes a version tag and nothing else. Composer and Packagist read the library's code straight from the tag, so the release attaches no assets and no release workflow runs.

A version tag is 3 numbers with an optional suffix, such as `1.2.3` or `1.2.3-rc.1`, with no `v`. Tag a commit on `main` only.

The `Draft release notes` workflow keeps a draft release, with notes for every pull request merged into `main`. By default, Release Drafter proposes the next minor version, such as `1.3.0` after `1.2.0`. To number releases by date instead, such as `26.12.0`, set the `RELEASE_VERSION_SCHEME` repository variable to `calver`.

## Release a version

A release starts on the repository's **Releases** page. Publishing the draft creates its tag.

To release a version:

1. On the **Releases** page, click **Edit** on the draft release. Without a draft, click **Draft a new release**.
2. Set the tag to the new version, such as `1.2.3`, with `main` as the target.
3. Optional: Edit the release notes.
4. Click **Publish release**. GitHub creates the tag.
5. Confirm that the release page shows the release as immutable, and that [Packagist](https://packagist.org/packages/alexskrypnyk/csvtable) lists the new version.

## Change the release process

To change how CsvTable releases, change the workflows in `.github/workflows` and update this guide in the same pull request. Keep these parts of the guide current:

- Where a release starts, and the buttons that start it
- What a release publishes, and where
- The secrets and settings each workflow needs
- The checks that confirm a release worked

The [Scaffold release documentation](https://getscaffold.dev/ci/release) explains each release workflow in depth.
