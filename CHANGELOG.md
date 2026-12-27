# Changelog

## 1.0.7 - 2026-12-28

### Added
- Added `Source::getEndpointAttributes()`, so custom sources can list the URL settings that only admins can set.

### Changed
- Only admins can now set the URL of a Matomo or Plausible source, or add environment variables and aliases to a source’s settings, so other users can no longer add Matomo sources unless `config/metrix.php` sets the URL. Saved sources keep working. If users who aren’t admins can manage sources on your site, check the URLs and environment variables your sources already use.
- Connecting or disconnecting a source now needs the **Sources** permission.

### Fixed
- Fixed a high-severity information disclosure vulnerability that could be exploited by users with permission to manage sources.
- Fixed a moderate-severity vulnerability in source connections.
- Fixed presets being removed from other environments after rebuilding project config and deploying it. If you’ve rebuilt project config before, rebuild it again after updating, while your presets are still there.
- Fixed an error when saving a preset with no widgets, or deploying one through project config.

## 1.0.6 - 2026-11-30

### Fixed
- Fixed a high-severity information disclosure vulnerability. ([GHSA-4q24-9q33-8335](https://github.com/verbb/metrix/security/advisories/GHSA-4q24-9q33-8335))

## 1.0.5 - 2026-10-17

### Fixed
- Fixed a missing exception class reference in credential source requests.

## 1.0.4 - 2026-05-03

### Changed
- Bump `verbb/auth` to allow `firebase/php-jwt` 7.x.

## 1.0.3 - 2025-09-02

### Added
- Add Region, Browser, Device Type and OS to available dimensions for Fathom.

### Fixed
- Fix Fathom “Today” values for Counter widget.
- Fix Fathom grouping and sorting for some dimensions.

## 1.0.2 - 2025-07-18

### Changed
- Update English translations.

## 1.0.1 - 2025-05-01

### Added
- Add correct headers to Plausible source requests.
- Add support for setting the Base URL for self-hosted Plausible setups.
- Add full stack trace error messages to log files.

### Fixed
- Fix logging error.
- Fix Plausible real-time data for self-hosted installs.
- Fix connection visual state for some sources when connected.

## 1.0.0 - 2025-02-26

### Added
- Initial release
