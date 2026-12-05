# H5D – Browser performance and slow-network resilience

Date: 2026-12-05.

## Method

Manual Chrome DevTools measurements against the local Aurora server at `http://127.0.0.1:8000`, using a Vite production build rather than the Vite development server. Measurements were taken on an authenticated dashboard and selected user pages. Network throttling and the Disable cache setting were varied as described below. Each reported result is a single observed run, not a median or a field Core Web Vitals result. Browser extensions were present; CPU throttling was not documented. The measurements used the existing local account and its selected mascot assets, not a controlled synthetic browser workload. Screenshot observations do not constitute a user study.

## H5D.1–H5D.2 – Dashboard network and cache

| Condition | Requests | Transferred (DevTools) | DOMContentLoaded | Load | Finish |
|---|---:|---:|---:|---:|---:|
| No throttling, cache disabled | 40 | 4.0 MB | 1.42 s | 2.13 s | 21.73 s |
| No throttling, cache enabled, repeat reload | 39 | 4.0 MB | 0.911 s | 2.19 s | 2.19 s |

The first Finish value includes a later action request; it is not the initial page load duration. Cache-enabled reload did not reduce the displayed transfer size. The inspected production JavaScript response (`app-BUK2aH4v.js`) had Content-Length 261251 and no Cache-Control, ETag, Last-Modified or Content-Encoding header. This confirms the absence of those headers for the inspected asset on the local server, not a general production cache failure. Most visible static requests returned full-size HTTP 200 responses. The observed embedded SVG memory-cache entries did not materially reduce total transfer.

Production server cache and HTTP compression configuration are deferred to L8.3. Hashed Vite assets can use long-lived immutable cache directives; non-hashed images need appropriate validation or versioned URLs. Authenticated HTML and private avatar responses must not be indiscriminately cached by shared caches. Verify actual headers and repeat measurements on the deployed server.

## H5D.3 – Rendering metrics

A recording covering a dashboard reload reported LCP 0.84 s and CLS 0.06, both within the conventional good thresholds (LCP <= 2.5 s, CLS <= 0.1). INP was not recorded. An earlier recording of an already loaded page (approximately 9.2 minutes) had no LCP and is excluded from initial-load evaluation. These single local observations do not establish the field 75th-percentile Core Web Vitals result.

Chrome Insights displayed estimated opportunities: render-blocking requests (905 ms), document request latency (505 ms and 108 kB), cache lifetimes (3.6 MB) and image delivery (2.7 MB). These are diagnostic estimates, not measured savings; they should not be added together. The LCP observation does not establish when the complete mascot scene became visible.

## H5D.4 – Slow 4G, cache disabled

| Page / state | Requests | Transferred (DevTools) | DOMContentLoaded | Load | Finish |
|---|---:|---:|---:|---:|---:|
| Dashboard | 39 | 4.0 MB | 10.79 s | 22.98 s | 22.98 s |
| Goals (`plans?tab=goals`) | 24 | 1.4 MB | 7.93 s | 9.58 s | 9.58 s |
| Mascot Studio, before fix | 39 | 5.6 MB | 12.90 s | 34.02 s | 34.02 s |
| Mascot Studio, after fix | 39 | 5.6 MB | 10.90 s | 23.36 s | 32.75 s |

### Defect and resolution

Before the fix, the mascot preview displayed an error even though its images eventually returned HTTP 200. The shared `waitForImages()` function imposed a 15-second deadline; in the failing run the background image request took 27.24 s. The H5D.4 patch removes that artificial failure deadline, waits for real image load/decode success or rejection, retains atomic scene reveal, and defers thumbnail requests until the initial scene has settled. The prior visible scene is retained during selection changes. No image dimensions or catalog paths were changed by this patch.

After the fix the screenshot shows a rendered mascot and an enabled Save button, with thumbnails requested after the main scene. The observed Load event occurred 10.66 s earlier (31.3% lower), DOMContentLoaded 2.00 s earlier (15.5% lower), and Finish 1.27 s earlier (3.7% lower). Total transfer and request counts were unchanged at the precision shown. Load and Finish are not equivalent to exact visual scene-ready time, and the change in Load partly reflects deferring thumbnail requests. The comparison is one run per condition; it does not establish repeatable percentage improvements. The practical defect was no longer present in the reported retest. Three isolated JavaScript tests were reported passing when the patch was prepared.

A stalled request can now keep the placeholder visible until the browser rejects or cancels that request; a slow transfer alone no longer triggers a false error. Tasks/Habits navigation, slow-network LCP/CLS, interaction metrics and exact scene-ready timings were not separately captured in the provided evidence.

## Follow-up and acceptance

H5D local diagnostic and mascot slow-network retest are complete. No production cache improvement is claimed. Repeat cache, compression and representative page measurements in L8.3; preferably collect multiple comparable cold/warm runs with a fixed viewport, account and browser configuration, and report medians and ranges. Include interaction and layout measurements under slow network and verify image failure/recovery behavior. H5E will run final automated regression checks; these are not yet reported as complete.
