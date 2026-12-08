// PM2 process file for the Next.js site. On the server:
//   npm ci && npm run build
//   pm2 start ecosystem.config.js && pm2 save && pm2 startup
// Environment values come from .env.production (copy .env.production.example); Next.js loads it on build and start.
module.exports = {
  apps: [
    {
      name: "residential-web",
      cwd: __dirname,
      script: "node_modules/next/dist/bin/next",
      args: "start -p 3000",
      env: { NODE_ENV: "production" },
      instances: 1,
      autorestart: true,
      max_memory_restart: "800M",
    },
  ],
};
