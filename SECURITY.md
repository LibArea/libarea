# Security Policy

## Supported Versions

Security fixes are applied to the latest release. The current stable version is
the only version that receives security backports; older releases are supported
until the next minor or major release is published.

| Version | Supported          |
| ------- | ------------------ |
| latest  | :white_check_mark: |
| < latest| :x:                |

## Reporting a Vulnerability

Please **do not open a public issue** for security problems. Use the private
channel instead so the issue can be fixed before it is disclosed.

- **Email:** budo@narod.ru

Include as much of the following as you can:

- A short description of the vulnerability and its impact.
- The affected version(s) and the environment (PHP version, web server,
  configuration relevant to the issue).
- Concrete steps to reproduce, or a minimal proof of concept.
- If you have it, a suggested fix.

You can expect an acknowledgement within 5 business days. After that we will
work with you on the fix and agree on a disclosure timeline — typically the
issue is disclosed once a patched release is available, or after 90 days if the
fix takes longer, unless there is evidence of active exploitation.

## Scope

This policy covers the blog / mini-CMS core (the HLEB2-based application in this
repository), including the admin panel, theme, plugin and comment/authoring
code, security headers and content rendering.

**Out of scope:**

- Server and network configuration that is not part of the application (DNS,
  the web server, the OS).
- Vulnerabilities that require the attacker to already have an `admin` role or
  server access. Admin-level rights are, by design, full code execution
  privileges (themes and plugins run with core rights).
- Best-practice suggestions without a concrete security impact.

## Acknowledgments

Reporters who follow the responsible-disclosure process above and whose reports
lead to a confirmed fix will be credited in the release notes (unless they ask
not to be mentioned).
