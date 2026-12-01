# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0, `magento/module-cms`, `magento/module-store`, `magento/module-theme` and
  `fewedev/base`.
- The plugin on Magento's widget block was replaced by an observer of the event `layout_generate_blocks_after`.

### Fixed

- Blocks inserted as widget into the content of a CMS page did not change the meta data of the page: Magento renders
  the content after the head of the page. The widgets are now read from the content before.
- The meta title of a block also replaced the visible heading of pages without their own heading, e.g. "Customer
  Login" on the login page. The heading stays now.
- Version 1 used a class of `infrangible/m2-core` without requiring that package; without it, compiling failed and the
  storefront showed errors. The module no longer needs it.

### Changed

- The columns of the table `cms_block` are declared in `db_schema.xml`. Existing installations keep their data.
- The meta data of a block is only applied if the block is active and assigned to the store view, like the widget
  shows it.
- The admin fields belong to the data source of the block form.
- The labels of the admin fields are translated into 24 locales.
- The module is loaded after the modules it uses.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.

### Added

- Unit tests.
- README with the behavior, the requirements and the installation.
