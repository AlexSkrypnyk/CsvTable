# Releasing

Follow this guide to release a new version of CsvTable. It's for maintainers with write access to the repository. It covers what a release publishes, the setup the release workflow needs and the steps to publish a version. To change the code, follow [`CONTRIBUTING.md`](CONTRIBUTING.md).

To change how this project releases, follow [Change the release process](#change-the-release-process).

## What a release publishes

A version tag is 3 numbers with an optional suffix, such as `1.2.3` or `1.2.3-rc.1`, with no `v`. Use only a suffix that Composer reads as a stability: `alpha`, `beta` or `RC`, optionally followed by a number. `Release PHP` accepts other suffixes too, but Composer skips those tags. A version tag starts the `Release PHP` workflow. The workflow checks the tag before it builds anything. It stops when the tag doesn't match the version format or the tagged commit isn't on `main`.

Each release reaches users 2 ways:

- Composer and Packagist read the library's code straight from the tag.
- The GitHub release carries `CsvTable.php` as a download, for projects that don't use Composer.

The `Draft release notes` workflow keeps a draft release, with notes for every pull request merged into `main`. By default, Release Drafter proposes the next minor version, such as `1.3.0` after `1.2.0`. To number releases by date instead, such as `26.12.0`, set the `RELEASE_VERSION_SCHEME` repository variable to `calver`.

In asset names, `TAG` is the version tag. A `.sha256` file holds the checksum of an asset, and an `.intoto.jsonl` file holds its build attestation: a signed record of the workflow run that built it. A release of a private repository carries no `.intoto.jsonl` file, because GitHub offers attestations for private repositories only on GitHub Enterprise Cloud. [`SECURITY.md`](SECURITY.md) shows how to verify an asset with both files.

### Release approval

The release workflow publishes from a job that uses the `release` environment. When the environment has a required reviewer, that job waits for the reviewer's approval, so a pushed tag doesn't publish by itself. Only version tags can deploy to the environment, and only its jobs read its secrets.

To create the environment, run the following command in the project's root directory:

```bash
curl -fsSL https://getscaffold.dev/install.sh | bash -s -- github --no-github-labels-prune
```

The command needs [GitHub CLI](https://cli.github.com) and a GitHub token in `SCAFFOLD_GITHUB_TOKEN`. It applies every section of [GitHub repository setup](https://getscaffold.dev/github), including the `tags` ruleset. That ruleset lets only the Maintain and Admin roles create, move or delete tags. The `--no-github-labels-prune` option keeps the labels that aren't in the command's list.

When the environment has no reviewers, the command makes the token's user its reviewer. To pick the reviewers, add `--github-release-reviewers=LOGIN1,LOGIN2` to the command.

Before you store a secret in the environment, check it:

1. Confirm that the output has a `Release environment: created`, `updated` or `unchanged` line.
2. Under **Settings > Environments > release**, add a `*.*.*` tag rule when no rule matches your version tags. An environment that already had deployment rules keeps them.
3. Delete every branch rule and every tag rule that matches more than your version tags, such as `*`.
4. Confirm that **Required reviewers** lists at least 1 maintainer.

A job reads the environment's secrets only when it runs from a version tag. Without this policy, a collaborator with write access can push a branch whose workflow uses the environment and read its secrets.

GitHub offers required reviewers on a private repository only on GitHub Enterprise. On a private repository, the command adds reviewers only from `--github-release-reviewers`, so pass that option on GitHub Enterprise. Without a required reviewer, a pushed version tag publishes without approval.

### Release signing

The release workflow signs every release asset, so anyone can confirm that a download comes from this project's maintainers. The workflow writes the asset's SHA-256 checksum to a `.sha256` file, then signs that file with the project's GPG key as a `.sha256.asc` file. The public half of the key lives on [keys.openpgp.org](https://keys.openpgp.org) under the project's signing address, alex+csvtable@drevops.com. Verifiers fetch it from there:

```mermaid
sequenceDiagram
    participant M as Maintainer
    participant K as keys.openpgp.org
    participant W as Release workflow
    participant V as Verifier
    M->>M: Create a key for the signing address
    M->>K: Upload the public key
    K-->>M: Email a confirmation link to the address
    M->>K: Confirm the address
    M->>W: Store the private key and the address as secrets
    W->>W: Write the asset's .sha256 file
    W->>K: Fetch the key confirmed for the address
    W->>W: Stop unless it is the stored private key
    W->>W: Sign the .sha256 file as .sha256.asc
    W->>V: Publish the asset, .sha256 and .sha256.asc
    V->>K: Fetch the key confirmed for the address
    V->>V: Check the signature, then the checksum
```

keys.openpgp.org publishes an address on a key only after the address owner confirms it from that mailbox. A verifier who fetches the key by the address gets the key the maintainers confirmed. Someone who changes the repository's secrets can't replace that key without access to the mailbox.

The release workflow stops until signing is set up. keys.openpgp.org links each address to 1 key, so this project signs with its own address, alex+csvtable@drevops.com.

To set up signing:

1. Create a signing key for the address. `gpg` asks for a passphrase and prints the key's fingerprint:

   ```bash
   gpg --quick-generate-key "CsvTable releases <alex+csvtable@drevops.com>" ed25519 sign 2y
   ```

2. Upload the public key to keys.openpgp.org:

   ```bash
   gpg --export KEY_FINGERPRINT | curl -T - https://keys.openpgp.org
   ```

3. Open the link that the upload prints, and request verification of the address. Confirm it from the email that keys.openpgp.org sends.
4. Create the `release` environment, as [Release approval](#release-approval) describes.
5. Store the private key, the signing address and the passphrase. The last 2 commands prompt for their values:

   ```bash
   gpg --armor --export-secret-keys KEY_FINGERPRINT | gh secret set GPG_PRIVATE_KEY --env release --repo AlexSkrypnyk/CsvTable
   gh secret set RELEASE_GPG_KEY_EMAIL --env release --repo AlexSkrypnyk/CsvTable
   gh secret set GPG_PASSPHRASE --env release --repo AlexSkrypnyk/CsvTable
   ```

Replace `KEY_FINGERPRINT` with the fingerprint from step 1. Export only that key into `GPG_PRIVATE_KEY`, because the workflow stops on a secret that holds more than 1 key.

The key expires after 2 years. Before then, extend it with `gpg --quick-set-expire KEY_FINGERPRINT 2y`, upload it again as in step 2 and store it again as in step 5.

### PHP release asset

`Release PHP` attaches `CsvTable.php` to the release. Its checksum and attestation go in `CsvTable-php-TAG.sha256` and `CsvTable-php-TAG.intoto.jsonl`.

Then the workflow publishes the release.

## Release a version

A release of this project starts on your machine, with a version tag. Follow 2 rules for every release:

- Release only by pushing the tag. `Release PHP` stops on a published release, so clicking **Publish release** on the draft leaves the release without its assets.
- Push 1 version tag at a time. `Release PHP` publishes 1 tag at a time, and each newly waiting run cancels the run that waited before it.

Release Drafter writes the notes from the titles and labels of the merged pull requests, and it rewrites the draft's notes when the tag is pushed. `Release PHP` waits up to 20 minutes for the `Draft release notes` runs to finish before it attaches the assets. To change a line in the notes, edit that pull request's title or labels before you push the tag.

Before the first release, set up [release signing](#release-signing) and turn on **Enable release immutability** under **Settings > General > Releases**. The [Scaffold GitHub setup](https://getscaffold.dev/github) turns the same setting on. To release a version:

1. On an up-to-date `main`, tag the commit and push the tag:

   ```bash
   git tag 1.2.3
   git push origin 1.2.3
   ```

2. On the **Actions** tab, open the `Release PHP` run for the tag. If the run shows **Review deployments**, click it, select `release` and click **Approve and deploy**.
3. Confirm that the run passes and that everything in [What a release publishes](#what-a-release-publishes) is published. Re-run a canceled or failed run from the **Actions** tab.
4. Confirm that the release page shows the release as immutable, and that [Packagist](https://packagist.org/packages/alexskrypnyk/csvtable) lists the new version.

To release a pre-release, tag a version with a suffix, such as `1.2.3-rc.1`. `Release PHP` marks its GitHub release as a pre-release.

## Change the release process

The maintainers decide how this project releases. To change where a release starts or where its assets get built, change the release workflows in `.github/workflows`.

When the process changes, update this guide in the same pull request as the workflow change. Keep these parts of the guide current:

- Where a release starts, and the commands or buttons that start it
- What each workflow publishes, and where
- The secrets and settings each workflow needs
- The checks that confirm a release worked

The [Scaffold release documentation](https://getscaffold.dev/ci/release) explains each release workflow in depth.
