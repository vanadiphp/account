# Security policy

## Supported versions

Security fixes are released for the latest version of `vanadiphp/account`.

| Version | Supported |
| --- | --- |
| 1.x / main | Yes |

## Reporting a vulnerability

Do not report security problems in public issues, discussions, or pull requests.

Report them privately through [GitHub's private vulnerability reporting](https://github.com/vanadiphp/account/security/advisories/new). If you cannot use GitHub, email [maosa.sam@gmail.com](mailto:maosa.sam@gmail.com) with `vanadiphp/account security` in the subject.

Include the affected version, steps to reproduce, and impact if known. You should get a reply within 3 working days. Once confirmed, a fix is released and a GitHub security advisory is published, crediting you unless you prefer to stay anonymous.

## Fiscal / eTIMS note

Never commit real KRA CMC keys, device serials tied to production PINs, or live sandbox credentials. Prefer mock driver for CI.
