// Baut den fertigen Deploy-Ordner dist/mitfahrboerse/:
//   dist/mitfahrboerse/                       ← Frontend (Vite-Build)
//   dist/mitfahrboerse/api/                   ← Backend (PHP)
//   dist/mitfahrboerse/api/config.local.php   ← Kopie von backend/config.production.php
// Diesen Ordner per FTP in den Webroot (z.B. htdocs/) hochladen.
//
// Die lokale Konfiguration (backend/config.local.php) kommt NIE in den Deploy-Ordner.

import { execSync } from 'node:child_process'
import { cpSync, copyFileSync, rmSync, existsSync, mkdirSync, readFileSync } from 'node:fs'
import { dirname, join, basename } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const out = join(root, 'dist', 'mitfahrboerse')
const prodConfig = join(root, 'backend', 'config.production.php')
const localConfig = join(root, 'backend', 'config.local.php')

// Nicht mit hochladen: Konfigurationen (werden gezielt behandelt) und Systemdateien
const EXCLUDE = new Set(['config.local.php', 'config.production.php', '.DS_Store'])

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

const deployedConfig = join(out, 'api', 'config.local.php')

if (existsSync(prodConfig)) {
  copyFileSync(prodConfig, deployedConfig)

  // Sicherheitsnetz: niemals versehentlich die lokale Config ausliefern
  if (existsSync(localConfig) && readFileSync(localConfig, 'utf8') === readFileSync(deployedConfig, 'utf8')) {
    throw new Error('config.production.php ist identisch mit config.local.php – Abbruch')
  }

  console.log('✓ Produktions-Konfiguration übernommen (api/config.local.php)')
} else {
  console.warn('⚠ backend/config.production.php fehlt – Deploy-Ordner enthält KEINE Konfiguration.')
  console.warn('  Entweder anlegen (Vorlage: backend/config.local.example.php) oder api/config.local.php auf dem Server belassen.')
}

console.log(`✓ Fertig: ${out}`)
