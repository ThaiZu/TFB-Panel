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

export async function downloadPdf(endpoint, queryParams, defaultFilename, options = {}) {
    // Build query string
    const params = new URLSearchParams(queryParams).toString();
    const url = `${endpoint}?${params}`;

    // Prepare fetch options
    const fetchOptions = {
        method: 'GET',
        headers: { 'Accept': 'application/pdf', ...(options.headers || {}) },
        credentials: options.credentials || 'same-origin',
        ...options
    };

    // Perform fetch
    const response = await fetch(url, fetchOptions);
    if (!response.ok) {
        throw new Error(`Error fetching PDF: ${response.status} ${response.statusText}`);
    }

    // Read binary data
    const blob = await response.blob();

    // Determine filename from header or fallback
    const disposition = response.headers.get('Content-Disposition') || '';
    const match = /filename="?(.+?)"?(;|$)/.exec(disposition);
    const filename = match ? match[1] : defaultFilename;

    // Create temporary anchor to trigger download
    const objectUrl = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = objectUrl;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    // Clean up
    URL.revokeObjectURL(objectUrl);
}