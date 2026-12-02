# Libraries shipped with the plugin

Copied from `vendor/` by `bin/build-lib.php`; do not edit by hand. Composer locks and audits the versions.

| Library | Version | License | Files |
|---|---|---|---|
| setasign/fpdi | v2.6.10 | MIT (`fpdi/LICENSE.txt`) | `fpdi/src/` |
| setasign/tfpdf | v1.33 | LGPL-2.1 (https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html) | `tfpdf/tfpdf.php`, `tfpdf/ttfonts.php` |

Used only when a signed copy of a PDF is made (`Pdf\Library::load()`), never on a page view.
