# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.1] - 2026-12-29

### Changed

- Don't expose server paths in the manager page options

### Fixed

- Don't create links inside MODX tags, HTML tags, HTML comments, scripts, styles and textareas
- Don't treat tags like `article` as the disabled tag `a`
- Prefer the longest link text, if link texts overlap
- Create links for link texts starting or ending with a punctuation mark
- Don't allow duplicate link texts when a link is updated
- Clear the resource cache when a link is created, updated or removed
- Use the right default chunk for the links
- Don't create links to missing, deleted or unpublished resources
- Show missing resources in the grid
- Allow spaces in the enabled contexts setting
- Fix deprecation notices with PHP 8.1+
- Show the right version in the manager

## [1.3.0] - 2022-02-02

### Changed

- Code refactoring
- Full MODX 3 compatibility
- Each crosslink can use multiple different url parameters.

## [1.2.2] - 2019-05-22

### Added

- enabledContexts and enabledTemplates system setting

### Changed

- Quote the the regular expression delimiter in the linktext

## [1.2.1] - 2019-01-28

### Added

- Don't display a crosslink to the same page
- Limit the replacements of a crosslink text in one resource

## [1.2.0] - 2019-01-15

### Added

- Don't replace crosslinks in definable html tags
- Don't replace crosslinks in all html tag attributes

## [1.1.0] - 2018-12-02

### Added

- Don't replace crosslinks in definable html tag attributes
- Edit Crosslinks system settings in the custom manager page

## [1.0.0] - 2018-11-14

### Added

- Initial release
