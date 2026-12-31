#!/bin/sh
# Rebuilds the website and admin panel from ui/. Needs: npm install react react-dom react-icons esbuild
cd "$(dirname "$0")"
E="${ESBUILD:-npx esbuild}"
O="--bundle --minify --jsx=automatic --loader:.js=jsx --target=chrome100,safari15.4,firefox105 --define:process.env.NODE_ENV=\"production\" --log-level=warning"
$E ui/main-site.jsx $O --outfile=public/assets/site.js
$E ui/main-admin.jsx $O --outfile=public/assets/admin.js
$E ui/plot3d.js $O --outfile=public/assets/plot3d.js
$E ui/site.css ui/admin.css --bundle --minify --target=chrome100,safari15.4,firefox105 --outdir=public/assets --log-level=warning
