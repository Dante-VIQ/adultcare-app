/**
 * WebMCP: exposes a few read-only tools to in-browser AI agents through
 * navigator.modelContext (https://webmachinelearning.github.io/webmcp/).
 * Nothing happens in browsers without that API. The tools call the site's own
 * read-only /mcp endpoint, so there is a single source of truth for the answers.
 */
const PUBLIC_PATHS = ['/', '/booking', '/all-services', '/all-about', '/facility', '/careteam', '/gallery', '/contact', '/terms', '/privacy'];

async function callServer(name, args = {}) {
    const response = await fetch('/mcp', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ jsonrpc: '2.0', id: Date.now(), method: 'tools/call', params: { name, arguments: args } }),
    });
    const body = await response.json();
    if (body.error) {
        throw new Error(body.error.message);
    }
    return body.result;
}

const toResult = (result) => ({
    content: result.content || [{ type: 'text', text: JSON.stringify(result.structuredContent ?? result) }],
    isError: !!result.isError,
});

const readOnly = { readOnlyHint: true };
const noInput = { type: 'object', properties: {}, additionalProperties: false };

export function buildTools() {
    return [
        {
            name: 'get_business_info',
            description: 'Name, address, phone, email, appointment hours and booking link of Amazing Palace Adult Family Home in Auburn, WA.',
            inputSchema: noInput,
            annotations: readOnly,
            execute: async () => toResult(await callServer('get_business_info')),
        },
        {
            name: 'list_services',
            description: 'Care services offered by the home, such as memory care, respite and assisted living.',
            inputSchema: noInput,
            annotations: readOnly,
            execute: async () => toResult(await callServer('list_services')),
        },
        {
            name: 'list_appointment_types',
            description: 'Free visits a family can book: facility tour, care assessment and virtual tour, with durations.',
            inputSchema: noInput,
            annotations: readOnly,
            execute: async () => toResult(await callServer('list_appointment_types')),
        },
        {
            name: 'check_availability',
            description: 'List open appointment times for a date (YYYY-MM-DD), optionally for one appointment type. Does not book anything.',
            inputSchema: {
                type: 'object',
                properties: {
                    date: { type: 'string', description: 'Date as YYYY-MM-DD' },
                    type: { type: 'string', enum: ['tour', 'assessment', 'virtual'], description: 'Optional appointment type' },
                },
                required: ['date'],
                additionalProperties: false,
            },
            annotations: readOnly,
            execute: async (args) => toResult(await callServer('check_availability', args || {})),
        },
        {
            name: 'open_booking_page',
            description: 'Take the user to the online booking page, where they choose a visit type and time and confirm the booking themselves.',
            inputSchema: noInput,
            execute: async () => {
                if (window.location.pathname !== '/booking') {
                    window.location.assign('/booking');
                }
                return { content: [{ type: 'text', text: 'Opening the booking page. The user completes the booking there.' }] };
            },
        },
    ];
}

export function registerWebMcp(nav = globalThis.navigator, path = globalThis.location?.pathname) {
    const ctx = nav && nav.modelContext;
    if (!ctx || !PUBLIC_PATHS.includes(path)) {
        return false;
    }

    const tools = buildTools();
    try {
        if (typeof ctx.registerTool === 'function') {
            tools.forEach((tool) => {
                try {
                    ctx.registerTool(tool);
                } catch (error) {
                    // already registered (e.g. page re-initialised) - ignore
                }
            });
        } else if (typeof ctx.provideContext === 'function') {
            ctx.provideContext({ tools });
        } else {
            return false;
        }
    } catch (error) {
        return false;
    }

    return true;
}

if (typeof window !== 'undefined') {
    registerWebMcp();
}
