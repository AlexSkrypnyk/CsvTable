# Security policy

Follow this page to report a security issue in CsvTable, or to check that a downloaded release came from it.

## Supported versions

Security fixes go into the latest release only. Before you report an issue, confirm that it affects the latest release or `main`.

## Report a vulnerability

Report a vulnerability privately, so it stays hidden until a fix is out. Use either channel:

- Open a [private security advisory](https://github.com/AlexSkrypnyk/CsvTable/security/advisories/new). The same form opens from **Report a vulnerability** on the repository's **Security** tab.
- Email security@drevops.com.

Keep the details out of public issues, pull requests and discussions.

Include the following in your report:

- The affected version, or the commit on `main`
- What an attacker can do with the issue
- The steps to reproduce it, with a proof of concept when you have one
- Any fix or workaround you know of

## What happens after you report

We reply to every report within 14 days. When we confirm the issue, we agree a disclosure date with you and prepare the fix in a private fork.

We disclose the issue in a GitHub security advisory, published with the release that fixes it. The advisory credits you unless you ask to stay anonymous, and it carries a CVE identifier when the issue needs one.

## How releases are signed

Each release asset comes with a `.sha256` file that holds its SHA-256 checksum, and a `.sha256.asc` file that holds a GPG signature of that checksum file. The release workflow signs with the maintainers' key. The public half of that key is on [keys.openpgp.org](https://keys.openpgp.org), under the project's signing address alex+csvtable@drevops.com:

```mermaid
sequenceDiagram
    participant M as Maintainers
    participant K as keys.openpgp.org
    participant W as Release workflow
    participant V as You
    M->>K: Upload the public key and confirm alex+csvtable@drevops.com
    W->>K: Fetch the key confirmed for alex+csvtable@drevops.com
    W->>W: Stop unless it is the signing key
    W->>V: Publish the asset, .sha256 and .sha256.asc
    V->>K: Fetch the key confirmed for alex+csvtable@drevops.com
    V->>V: Check the signature, then the checksum
```

keys.openpgp.org publishes an address on a key only after the address owner confirms it from that mailbox. When you fetch the key by the address, you get the key the maintainers confirmed. A signature that checks against that key shows that the maintainers' release workflow signed the checksums, and a matching checksum shows that the asset is the one it signed.

## Verify a PHP release asset

Each release carries `CsvTable.php`, a SHA-256 checksum file, its signature and, while the repository is public, a build provenance attestation. The attestation shows that this repository's release workflow built the asset. To verify a downloaded `CsvTable.php`:

1. From the release page, download `CsvTable.php` and `CsvTable-php-TAG.sha256`.
2. Check the checksum:

   ```bash
   sha256sum --check --ignore-missing CsvTable-php-TAG.sha256
   ```

   On macOS, run `shasum -a 256 --check --ignore-missing CsvTable-php-TAG.sha256` instead.

3. Download `CsvTable-php-TAG.sha256.asc`. Check the signature against the key that keys.openpgp.org has confirmed for alex+csvtable@drevops.com:

   ```bash
   curl -fsSL https://keys.openpgp.org/vks/v1/by-email/alex%2Bcsvtable%40drevops.com | gpg --dearmor > release-key.gpg
   gpgv --keyring ./release-key.gpg CsvTable-php-TAG.sha256.asc CsvTable-php-TAG.sha256
   ```

   `gpgv` trusts only the key in `release-key.gpg`, so a signature by any other key fails.

4. Check the attestation with [GitHub CLI](https://cli.github.com/). The check passes only for a file that the release workflow built from the release's tag:

   ```bash
   gh attestation verify CsvTable.php --repo AlexSkrypnyk/CsvTable --cert-identity-regex '^https://github\.com/(?i:alexskrypnyk/csvtable)/\.github/workflows/release-php\.yml@refs/tags/\QTAG\E$'
   ```

Replace `TAG` with the release's tag. The attestation names the repository with its exact case, so `(?i:...)` matches the repository in any case. `\Q...\E` matches the tag literally. A release of a private repository carries no attestation, so skip step 4 for it.
