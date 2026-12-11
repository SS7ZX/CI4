import declaration from './extension.json' with { type: 'json' };
import { createCanvas, CanvasError, joinSession } from '@github/copilot-sdk/extension';
import http from 'node:http';
import fs from 'node:fs/promises';
import path from 'node:path';
import { randomUUID } from 'node:crypto';

const instances = new Map();
const allowedViews = new Set(['use-case', 'architecture', 'flow', 'state', 'erd']);

function statePath(instanceId) {
  return path.join(process.cwd(), 'docs', 'audit', 'uml-visual', `${instanceId}.json`);
}

function visualPath(fileName) {
  return path.join(process.cwd(), 'docs', 'audit', 'uml-visual', fileName);
}

async function readView(instanceId) {
  try {
    const raw = await fs.readFile(statePath(instanceId), 'utf8');
    const data = JSON.parse(raw);
    if (data.format !== 'cv-maker-uml-visual' || data.version !== 1 || !allowedViews.has(data.view)) {
      throw new Error('invalid state');
    }
    return data.view;
  } catch (error) {
    if (error?.code === 'ENOENT') return 'architecture';
    throw new CanvasError('STATE_READ_FAILED', 'Visual state is corrupted or unreadable.');
  }
}

async function writeView(instanceId, view) {
  if (!allowedViews.has(view)) throw new CanvasError('INVALID_VIEW', 'Unknown visual view.');
  const file = statePath(instanceId);
  await fs.mkdir(path.dirname(file), { recursive: true });
  const temporary = `${file}.${randomUUID()}.tmp`;
  await fs.writeFile(temporary, JSON.stringify({
    format: 'cv-maker-uml-visual',
    version: 1,
    view,
  }, null, 2), 'utf8');
  await fs.rename(temporary, file);
  return view;
}

async function startServer(instanceId) {
  const existing = instances.get(instanceId);
  if (existing) return existing.url;

  const html = await fs.readFile(visualPath('index.html'), 'utf8');
  const css = await fs.readFile(visualPath('styles.css'), 'utf8');
  const js = await fs.readFile(visualPath('visual.js'), 'utf8');
  let view = await readView(instanceId);

  const server = http.createServer(async (request, response) => {
    const url = new URL(request.url || '/', 'http://127.0.0.1');
    if (request.method === 'GET' && url.pathname === '/') {
      response.writeHead(200, {
        'Content-Type': 'text/html; charset=utf-8',
        'Cache-Control': 'no-store',
        'Content-Security-Policy': "default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:",
      });
      response.end(html);
      return;
    }
    if (request.method === 'GET' && /^\/(?:uml|erd)\/[a-z0-9._-]+\.svg$/i.test(url.pathname)) {
      const relative = url.pathname.slice(1).replaceAll('/', path.sep);
      const file = relative.startsWith(`uml${path.sep}`)
        ? path.join(process.cwd(), 'docs', 'audit', 'uml-visual', relative)
        : path.join(process.cwd(), 'docs', 'audit', relative);
      try {
        const svg = await fs.readFile(file);
        response.writeHead(200, {
          'Content-Type': 'image/svg+xml',
          'Cache-Control': 'no-store',
          'X-Content-Type-Options': 'nosniff',
        });
        response.end(svg);
      } catch {
        response.writeHead(404);
        response.end('Not found');
      }
      return;
    }
    if (request.method === 'GET' && url.pathname === '/styles.css') {
      response.writeHead(200, { 'Content-Type': 'text/css; charset=utf-8', 'Cache-Control': 'no-store' });
      response.end(css);
      return;
    }
    if (request.method === 'GET' && url.pathname === '/visual.js') {
      response.writeHead(200, { 'Content-Type': 'text/javascript; charset=utf-8', 'Cache-Control': 'no-store' });
      response.end(js);
      return;
    }
    if (request.method === 'GET' && url.pathname === '/api/state') {
      response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
      response.end(JSON.stringify({ view }));
      return;
    }
    if (request.method === 'POST' && url.pathname === '/api/view') {
      let body = '';
      for await (const chunk of request) body += chunk;
      let data;
      try {
        data = JSON.parse(body);
      } catch {
        response.writeHead(400, { 'Content-Type': 'application/json' });
        response.end(JSON.stringify({ error: 'Invalid JSON.' }));
        return;
      }
      if (!allowedViews.has(data.view)) {
        response.writeHead(400, { 'Content-Type': 'application/json' });
        response.end(JSON.stringify({ error: 'Unknown view.' }));
        return;
      }
      await writeView(instanceId, data.view);
      view = data.view;
      response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
      response.end(JSON.stringify({ view }));
      return;
    }
    response.writeHead(404);
    response.end('Not found');
  });

  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, '127.0.0.1', resolve);
  });
  const address = server.address();
  if (!address || typeof address === 'string') throw new CanvasError('SERVER_START_FAILED', 'Could not start visual server.');
  const url = `http://127.0.0.1:${address.port}/`;
  instances.set(instanceId, { server, url });
  return url;
}

const actionHandlers = {
  set_view: async ({ instanceId, input }) => {
    const view = await writeView(instanceId, input.view);
    const instance = instances.get(instanceId);
    if (instance) {
      // The browser reload state from the API on its next action/refresh.
      instance.view = view;
    }
    return { view };
  },
};

const session = await joinSession({
  canvases: declaration.canvases.map((canvas) => createCanvas({
    ...canvas,
    actions: canvas.actions?.map((action) => ({
      ...action,
      handler: actionHandlers[action.name],
    })),
    open: async ({ instanceId }) => startServer(instanceId),
    onClose: async ({ instanceId }) => {
      const instance = instances.get(instanceId);
      if (instance) {
        await new Promise((resolve) => instance.server.close(resolve));
        instances.delete(instanceId);
      }
    },
  })),
});
