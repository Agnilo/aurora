# Open release checks

## Dependency notices

255 packages are installed; 248 have collected notices. 50 lockfile packages are not installed on the audited Windows environment. All 305 have declared license metadata. The seven installed entries below have no collected notice. Metadata alone is not clearance.

| Package | Version | Declared license | Next action |
|---|---|---|---|
| @esbuild/win32-x64 | 0.25.12 | MIT | Platform-specific build binary; check parent project notice and whether binary is distributed. |
| @rollup/rollup-win32-x64-gnu | 4.68.8 | MIT | Platform-specific build binary; check parent project notice and whether binary is distributed. |
| @rollup/rollup-win32-x64-msvc | 4.68.8 | MIT | Platform-specific build binary; check parent project notice and whether binary is distributed. |
| agent-base | 6.0.2 | MIT | Retrieve exact-version upstream notice; check package source and preserve notice if distributed. |
| alpinejs | 3.15.1 | MIT | Priority: bundled in browser; retrieve matching release notice from Alpine repository. |
| dlv | 1.1.3 | MIT | Retrieve exact-version upstream notice; check package source and preserve notice if distributed. |
| https-proxy-agent | 5.0.1 | MIT | Retrieve exact-version upstream notice; check package source and preserve notice if distributed. |

Additional upstream sources to inspect: [Alpine license](https://github.com/alpinejs/alpine/blob/main/LICENSE.md), [esbuild](https://github.com/evanw/esbuild), [Rollup](https://github.com/rollup/rollup), [proxy-agents](https://github.com/TooTallNate/proxy-agents), [dlv](https://github.com/lukeed/dlv). These are reference locations, not verified copies of every exact-version notice.

## Static asset review (updated)

- The latest static audit found 91 files, compared with 196 previously. No Unsplash-named files remain.
- 84 mascot PNGs, five welcome images, one badge placeholder and one empty favicon were audited. The included original `public/images/mascot/face/expressions/sad.png` must be restored because the historical face-items migration explicitly validates it. Expected total after extraction: 92, including 85 mascot files.
- Comparison with the earlier SQLite snapshot shows that the restored sad expression is the only missing path from that snapshot's mascot item layers and hair color mappings. The current live database has not been inspected; verify the catalog there and run fresh-database tests before deployment.
- Confirm project-specific image inputs and rights, and separately inventory DB-managed badges and user uploads. The audit does not prove image provenance.
- The older application layout still contains optional fallback references to the deleted Unsplash background and `background.webp`; remove that obsolete guarded block during source cleanup if it remains in the current local source. It is not needed for the current design.

## Before launch

- Complete missing notices, including upstream Lucide/Feather for actual version.
- Build with locked dependencies and identify actual shipped JS/CSS/fonts; preserve relevant copyright and license texts with deployed artifacts. Keep build-tool and dev-test license records separately if not deployed.
- Verify that the production build and database-managed assets contain no unverified stock photographs; the latest static audit no longer lists Unsplash filenames.
- Confirm project-specific image provenance and rights to reference inputs; record sources for future uploads.
- Add a public credits/licenses page with the applicable actual notices, not this internal review register.
- Confirm Aurora's own source-code license separately; the Laravel skeleton metadata is not evidence that the author intends to release Aurora under MIT.
