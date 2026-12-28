# FilePond PDF Preview

- The browser displayed `Couldn't load plugin.` for uploaded PDF documents because `filepond-plugin-pdf-preview` renders PDFs through a native browser `<object>` plugin.
- PDF preview is opt-in through `VITE_FILEPOND_PDF_PREVIEW=true`; uploads do not depend on PDF preview.
- Keep browser tests focused on upload completion and submitted media IDs unless PDF preview is explicitly enabled and supported by the test browser.
- When browser errors still reference removed component expressions, compare the source component with `bootstrap/ssr/ssr.js`; rebuild the frontend assets before treating the stale generated bundle as an application regression.
- FilePond browser waits must use an application-owned completion marker set after the server upload callback, together with FilePond's `processing-complete` state; visible status text alone can be stale.
- Keep a processed FilePond server ID in the parent form without feeding the relative `uploads/...` path back into FilePond as a source; doing so triggers an invalid browser request to the application route.
