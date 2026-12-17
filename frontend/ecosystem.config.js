// PM2 process file for the Next.js site. On the server:
//   npm ci && npm run build
//   pm2 start ecosystem.config.js && pm2 save && pm2 startup
// Environment values come from .env.production (copy .env.production.example); Next.js loads it on build and start.
//
// Port and process name are not fixed. Set them in .env.production when 3000 is taken (another site on the same machine):
//   WEB_PORT=3010            the port `next start` listens on (default 3000). Nginx proxy_pass must use the same number.
//   WEB_NAME=pilestone-web   the PM2 process name (default residential-web). Two sites in one PM2 need two names.
// PM2 does not read .env.production (only Next.js does), so the two values are read from it here. A real environment
// variable of the same name wins, which is handy for a one-off:  WEB_PORT=3010 pm2 start ecosystem.config.js
const fs = require("fs");
const path = require("path");

function fromEnvFile(key) {
  try {
    const text = fs.readFileSync(path.join(__dirname, ".env.production"), "utf8");
    const line = text.match(new RegExp("^" + key + "=(.*)$", "m"));
    return line ? line[1].trim().replace(/^["']|["']$/g, "") : undefined;
  } catch {
    return undefined; // no .env.production yet: the defaults below apply
  }
}

const setting = (key, fallback) => process.env[key] || fromEnvFile(key) || fallback;

const port = String(setting("WEB_PORT", "3000"));
if (!/^\d{4,5}$/.test(port) || Number(port) < 1024 || Number(port) > 65535) {
  throw new Error(`WEB_PORT must be a port number (1024-65535), got "${port}"`);
}

const name = setting("WEB_NAME", "residential-web");
if (!/^[\w.-]+$/.test(name)) {
  throw new Error(`WEB_NAME may only have letters, digits, "_", "-" and ".", got "${name}"`);
}

module.exports = {
  apps: [
    {
      name,
      cwd: __dirname,
      script: "node_modules/next/dist/bin/next",
      args: `start -p ${port}`,
      env: { NODE_ENV: "production" },
      instances: 1,
      autorestart: true,
      max_memory_restart: "800M",
    },
  ],
};
