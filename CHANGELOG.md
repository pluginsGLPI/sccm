# Change Log

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

<<<<<<< HEAD
## [2.7.1] - 2026-11-05

### Added

- Add Transifex translations link to README
=======
## [Unreleased]

### Fixed

- Remove 2 SQL queries run by the plugin on every GLPI request
- Saving an SCCM configuration no longer waits on the SQL Server connection; `Test connection` now times out after 5 seconds
- Add connect and total timeouts to the `SCCMPush` inventory requests
- `SCCMCollect` loads device data by batches of 500 devices instead of 8 SQL Server queries per device

### Changed

- Make the plugin compatible with the Content Security Policy

## [2.6.2] - 2026-11-05
>>>>>>> 0cc5010 (feat: make plugin CSP compliant (#209))

### Fixed

- Fix `Clear` checkbox not erasing the stored SCCM database password and inventory credentials
- Fix inventoried BIOS date, volume names and LastHWScan time, stop sending slot labels as memory type (on next inventory, existing dynamic volumes are recreated with their history lost, and former `BANK n` memory types and memory components are left orphaned)

## [2.7.0] - 2026-10-06

### Added

- GLPI 12 compatibility

### Fixed

- CI: fix Psalm cache directory, drop the stray `glpi-project/tools` composer dependency, declare a unique composer autoloader suffix

## [2.6.1] - 2026-08-04

### Fixed

- Encrypt stored auth credentials, parameterize device queries, escape XML/error output
- Sanitize invalid characters from SCCM

## [2.6.0] - 2026-05-26

### Added

- Handle multiple SCCM configuration
- Add `collection` scope
- PHPUnit test suite for XML generation and query building logic

### Fixed

- Reduce MSSQL connections from N*8 per device to 2 per config by sharing a single connection across all per-device data fetching

## [2.5.1] - 2025-10-07

Compatible with GLPI 11.0.x

### Fixed

- Fix config page error on display
- Fix `password` value not saved
- Drop `mssql_connect` prerequisites
- Fix option ```verify_ssl_cert``` not working for connections

## [2.5.0] - 2025-10-01

### Added

- GLPI 11 compatibility

## [2.4.4] - 2025-09-24

Compatible with GLPI 10.0.x

### Added

### Fixed

- Fix option ```Use LastHWScan``` that no longer worked.
