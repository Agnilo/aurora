# H5C – Static PNG optimization

Date: 2026-12-05. Scope: the 104 PNG images in `public/images/mascot/` and `public/images/welcome/`.

## Method

Original uploaded archives supplied exact baseline byte counts. The mascot archive was supplied after background optimization; the original background archive was used for the baseline instead. Optimized PNGs were selected only if smaller and decoded RGBA pixels and image dimensions were identical. The final local inventory (CSV) was compared with the delivered archives and original bytes for two unchanged files. No images were removed, renamed, resized or converted to another format.

## Results

| Group | Files | Before (bytes) | After (bytes) | Saved (bytes) | Reduction |
|---|---:|---:|---:|---:|---:|
| Mascot backgrounds | 8 | 11411014 | 8084412 | 3326602 | 29.15% |
| Other mascot assets | 92 | 15506079 | 13905659 | 1600420 | 10.32% |
| Welcome | 4 | 1791207 | 1562079 | 229128 | 12.79% |
| Total | 104 | 28708300 | 23552150 | 5156150 | 17.96% |

Total size fell from 27.38 MiB to 22.46 MiB (4.92 MiB saved; 1 MiB = 1,048,576 bytes). Exact original archive sizes were used instead of the rounded initial CSV size values. All 104 paths, final byte counts, SHA-256 hashes, decoded RGBA pixel buffers and dimensions were checked. 102 files were reduced, two unchanged.

## Upload handling

H5C.4 keeps the smaller successful PNG encoding from GD compression levels 6 and 9, with existing size and transparency validation. The creator reported that the mascot PHPUnit tests and PHPStan passed. The upload path already uses GD, which can normalize PNG alpha values; the extra compression step does not introduce additional pixel loss relative to that existing processing. It does not promise a byte- or pixel-identical copy of arbitrary input PNGs.

## Limitations and follow-up

This measures the entire static image inventory, not the bytes downloaded on one page, network latency or browser rendering time. Actual user-facing benefit depends on which files are requested, browser caching and network conditions. H5D will measure browser performance separately. Existing C2PA signatures may no longer be valid after re-encoding; preserve original archives. The mascot catalog cleanup (seven candidates, three additional historical migration dependencies) is deferred to L8.2. Badge storage and assets outside the measured directories are excluded. Results are technical measurements, not a user study.
