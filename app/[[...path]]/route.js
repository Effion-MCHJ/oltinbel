import { createHandler } from '../../src/server.js';
import { nodeStore } from '../../src/node-store.js';

export const dynamic = 'force-dynamic';
export const runtime = 'nodejs';
const handle = createHandler(nodeStore, process.env);
export { handle as GET, handle as HEAD, handle as POST, handle as PUT, handle as DELETE };
