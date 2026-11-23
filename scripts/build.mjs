// Baut den fertigen Deploy-Ordner dist/mitfahrboerse/:
//   dist/mitfahrboerse/          ← Frontend (Vite-Build)
//   dist/mitfahrboerse/api/      ← Backend (PHP), ohne config.local.php
// Diesen Ordner per FTP in den Webroot (z.B. htdocs/) hochladen.

import { execSync } from 'node:child_process'
import { cpSync, rmSync, existsSync, mkdirSync } from 'node:fs'
import { dirname, join, basename } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const out = join(root, 'dist', 'mitfahrboerse')

// Nicht mit hochladen: lokale Konfiguration und Entwicklungsdateien
const EXCLUDE = new Set(['config.local.php', '.DS_Store'])

console.log('→ Frontend bauen')
execSync('npm run build', { cwd: join(root, 'frontend'), stdio: 'inherit' })

console.log('→ Deploy-Ordner zusammenstellen')
rmSync(join(root, 'dist'), { recursive: true, force: true })
mkdirSync(out, { recursive: true })

cpSync(join(root, 'frontend', 'dist'), out, { recursive: true })
cpSync(join(root, 'backend'), join(out, 'api'), {
  recursive: true,
  filter: (src) => !EXCLUDE.has(basename(src)),
})

if (existsSync(join(out, 'api', 'config.local.php'))) {
  throw new Error('config.local.php darf nicht im Deploy-Ordner landen')
}

console.log(`✓ Fertig: ${out}`)
console.log('  Auf dem Server einmalig api/config.local.php anlegen (Vorlage: api/config.local.example.php).')
