export async function api(endpoint, { method = 'GET', data = null, headers = {} } = {}) {
    let url = '/panel' + endpoint;
    const opts = { method, headers: { ...headers } };

    // GET → query string
    if (method === 'GET' && data) {
        url += '?' + new URLSearchParams(data);
    }
    // inne metody → JSON body
    else if (data) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(data);
    }

    const res = await fetch(url, opts);

    // spróbuj sparsować JSON,
    // jeśli nie ma body lub to nie jest JSON, payload będzie null
    let payload = null;
    try {
        payload = await res.json();
    } catch (e) {
        // ignore
    }

    // Zwracamy zawsze pełen obiekt
    return {
        ok:      res.ok,
        status:  res.status,
        data:   payload,
        ...payload
    };
}


export async function downloadPdf(endpoint, payload = {}, defaultFilename = "document.pdf", method = "GET") {
    try {

        let fetchOptions = {
            method: method.toUpperCase(),
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/pdf"
            },
            credentials: "same-origin"
        };

        let url = `/panel${endpoint}`;

        if (fetchOptions.method === "GET") {
            const query = new URLSearchParams(payload).toString();
            url += "?" + query;
        } else {
            fetchOptions.body = JSON.stringify(payload);
        }
        const response = await fetch(url, fetchOptions);
        if (!response.ok) {
            let errorMessage = "";

            switch (response.status) {
                case 404:
                    errorMessage = "ENDPOINT_NOT_FOUND " + endpoint;
                    break;
                case 403:
                    errorMessage = "FORBIDDEN";
                    break;
                case 500:
                    errorMessage = "INTERNAL_SERVER_ERROR";
                    break;
                default:
                    errorMessage = `ERROR: ${response.status} ${response.statusText}`;
                    break;
            }

            const contentType = response.headers.get("Content-Type") || "";
            if (contentType.includes("application/json")) {
                const errorData = await response.json();
                if (errorData.message) {
                    // Jeśli `message` to tablica, to złącz
                    errorMessage = Array.isArray(errorData.message)
                        ? errorData.message.join(", ")
                        : errorData.message;
                }
            }

            throw new Error(errorMessage);
        }

        const blob = await response.blob();

        const disposition = response.headers.get("Content-Disposition") || "";

        const match = /filename="?(.+?)"?(;|$)/.exec(disposition);
        const filename = match ? match[1] : defaultFilename;

        const downloadUrl = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = downloadUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(downloadUrl);

    } catch (err) {
        Swal.fire({
            icon: "error",
            title: errorTitle(),
            text: err.message || "PDF_DOWNLOAD_ERROR"
        });
    }
}

export async function downloadCsv(endpoint, payload = {}, defaultFilename = "export.csv", method = "GET") {
    try {
        let fetchOptions = {
            method: method.toUpperCase(),
            headers: {
                "Content-Type": "application/json",
                "Accept": "text/csv"
            },
            credentials: "same-origin"
        };

        let url = `/panel${endpoint}`;

        if (fetchOptions.method === "GET") {
            const query = new URLSearchParams(payload).toString();
            url += "?" + query;
        } else {
            fetchOptions.body = JSON.stringify(payload);
        }

        const response = await fetch(url, fetchOptions);

        if (!response.ok) {
            let errorMessage = "";

            switch (response.status) {
                case 404:
                    errorMessage = "ENDPOINT_NOT_FOUND " + endpoint;
                    break;
                case 403:
                    errorMessage = "FORBIDDEN";
                    break;
                case 500:
                    errorMessage = "INTERNAL_SERVER_ERROR";
                    break;
                default:
                    errorMessage = `ERROR: ${response.status} ${response.statusText}`;
                    break;
            }

            const contentType = response.headers.get("Content-Type") || "";
            if (contentType.includes("application/json")) {
                const errorData = await response.json();
                if (errorData.message) {
                    errorMessage = Array.isArray(errorData.message)
                        ? errorData.message.join(", ")
                        : errorData.message;
                }
            }

            throw new Error(errorMessage);
        }

        const blob = await response.blob();

        const disposition = response.headers.get("Content-Disposition") || "";
        const match = /filename="?(.+?)"?(;|$)/.exec(disposition);
        const filename = match ? match[1] : defaultFilename;

        const downloadUrl = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = downloadUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(downloadUrl);

    } catch (err) {
        Swal.fire({
            icon: "error",
            title: errorTitle(),
            text: err.message || "CSV_DOWNLOAD_ERROR"
        });
    }
}


// export async function downloadPdf(endpoint, queryParams, defaultFilename, options = {}, method = "GET") {
//     // Build query string for GET requests
//     const params = new URLSearchParams(queryParams).toString();
//     let url = `/panel${endpoint}`;
//
//     // For GET requests, append query parameters to URL
//     if (method.toUpperCase() === 'GET' && params) {
//         url += `?${params}`;
//     }
//
//     console.log(options)
//     // Prepare fetch options
//     const fetchOptions = {
//         method: method.toUpperCase(),
//         headers: { 'Accept': 'application/pdf', ...(options.headers || {}) },
//         credentials: options.credentials || 'same-origin'
//     };
//
//     // For POST/PUT/PATCH requests, add body from options
//     if (method.toUpperCase() !== 'GET' && options.body) {
//         if (typeof options.body === 'object' && !options.headers['Content-Type']) {
//             fetchOptions.headers['Content-Type'] = 'application/json';
//             fetchOptions.body = JSON.stringify(options.body);
//         } else if (typeof options.body === 'string') {
//             fetchOptions.body = options.body;
//         }
//     }
//
//     // Perform fetch
//     const response = await fetch(url, fetchOptions);
//     if (!response.ok) {
//         throw new Error(`Error fetching PDF: ${response.status} ${response.statusText}`);
//     }
// return
//     // Read binary data
//     const blob = await response.blob();
//
//     // Determine filename from header or fallback
//     const disposition = response.headers.get('Content-Disposition') || '';
//     const match = /filename="?(.+?)"?(;|$)/.exec(disposition);
//     const filename = match ? match[1] : defaultFilename;
//
//     // Create temporary anchor to trigger download
//     const objectUrl = URL.createObjectURL(blob);
//     const a = document.createElement('a');
//     a.href = objectUrl;
//     a.download = filename;
//     document.body.appendChild(a);
//     a.click();
//     document.body.removeChild(a);
//
//     // Clean up
//     URL.revokeObjectURL(objectUrl);
// }

function errorTitle() {
    return {fr: 'Erreur', nl: 'Fout', it: 'Errore', pl: 'B\u0142\u0105d'}[document.documentElement.lang] || 'Error';
}
