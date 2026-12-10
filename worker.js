export default {
  async fetch(request, env, ctx) {
    // 1. Parse the incoming request URL
    const incomingUrl = new URL(request.url);

    // 2. Define the base URL of the target API
    const targetBaseUrl = 'https://linkly.onrender.com/api';

    // 3. Create a new URL object for the target API
    const targetUrl = new URL(targetBaseUrl);

    // 4. Copy all query parameters from the incoming request to the target URL
    //    This includes ?api=<api_key>&url=https://example.com&alias=optional
    incomingUrl.searchParams.forEach((value, key) => {
      targetUrl.searchParams.set(key, value);
    });

    // 5. (Optional but recommended) Only allow GET requests for this proxy
    if (request.method !== 'GET') {
      return new Response('Method Not Allowed', {
        status: 405,
        headers: { 'Allow': 'GET' },
      });
    }

    // 6. Fetch the target URL
    //    We pass the original request object to preserve headers (like User-Agent) if needed.
    //    Alternatively, you can use fetch(targetUrl.toString()) for a simple GET.
    const response = await fetch(targetUrl.toString(), {
      method: request.method,
      headers: request.headers,
    });

    // 7. (Optional) Add CORS headers to the response so it can be called from browsers
    const newResponse = new Response(response.body, response);
    newResponse.headers.set('Access-Control-Allow-Origin', '*');

    // 8. Return the response from the target API to the client
    return newResponse;
  },
};
