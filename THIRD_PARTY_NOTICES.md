# Aurora – Third-party notices

Inventory snapshot: 2026-12-04. **Working documentation; outstanding items remain before public release.**

This file records third-party materials separately from Aurora's own application code and design. It does not grant a license to Aurora itself, establish ownership of visual assets, or replace upstream license texts. The inventory includes development tooling as well as application dependencies; it is not a production bundle manifest.

## Principal dependencies

| Component | Version | Declared license | Source |
|---|---|---|---|
| laravel/framework | v12.75.0 | MIT | [Upstream](https://github.com/laravel/framework) |
| bootstrap | 5.3.3 | MIT | [Upstream](https://github.com/twbs/bootstrap) |
| alpinejs | 3.15.1 | MIT | [Upstream](https://github.com/alpinejs/alpine) |
| axios | 1.21.1 | MIT | [Upstream](https://github.com/axios/axios) |
| sortablejs | 1.15.0 | MIT | [Upstream](https://github.com/SortableJS/Sortable) |
| @popperjs/core | 2.11.8 | MIT | [Upstream](https://popper.js.org/) |
| spatie/laravel-permission | 6.25.0 | MIT | [Upstream](https://github.com/spatie/laravel-permission) |
| mallardduck/blade-lucide-icons | 2.0.33 | MIT | [Upstream](https://github.com/mallardduck/blade-lucide-icons) |
| @fontsource/dm-sans | 5.3.0 | OFL-1.1 | [Upstream](https://fontsource.org/fonts/dm-sans) |
| @fontsource/jetbrains-mono | 5.3.0 | OFL-1.1 | [Upstream](https://fontsource.org/fonts/jetbrains-mono) |

The font packages contain their original OFL notices; preserve them alongside the redistributed fonts. The Blade Lucide wrapper's MIT notice is included, but the upstream Lucide ISC and Feather MIT notices also need to be retained for the actual icon version distributed. See [Lucide license](https://github.com/lucide-icons/lucide/blob/main/LICENSE).

Nette Schema and Nette Utils offer alternative licenses. Their collected license text explicitly permits choosing the BSD terms; Aurora intends to use that option. Preserve the original license files. MPL-2.0 and CC-BY-4.0 entries are present in the development dependency tree; review actual redistribution and modifications rather than assuming these are shipped or that all dependencies are MIT.

## Visual materials

- Mascot layers, catalog elements, branding and badges: visual assets created or adapted for Aurora, subject to source verification. Review original inputs and third-party material before claiming rights. The uploaded inventory is metadata only; it does not prove provenance.
- Previously retained Unsplash photographs were removed from the current static inventory. No Unsplash attribution is asserted for the remaining files. Check database-managed assets and deployed output separately.
- User uploads and DB-managed assets not included in the static inventory require a separate check.

## License texts and review records

- [Dependency register](docs/licensing/DEPENDENCIES.md) – all 305 locked packages, exact versions and links to the original collected texts.
- [Asset register](docs/licensing/ASSETS.md) – 92 expected paths (91 audited + one restored original) and SHA-256 hashes, grouped for review.
- [Release checklist](docs/licensing/REVIEW.md) – missing notices, asset provenance and deployment actions.
- Original collected notice files: `docs/licensing/notices/`.

Refresh the inventory after dependency or asset changes. Before distribution, make the applicable complete notices available with the production artifacts, including browser-delivered code, fonts and icons. Do not rely solely on this summary.
