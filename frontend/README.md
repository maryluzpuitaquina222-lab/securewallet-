# SecureWallet

Billetera electrónica segura — Examen Final INF781.

## Arquitectura
- Backend: Laravel 13 + Sanctum + PostgreSQL
- Frontend: React (Vite) + React Router + Axios

## Instalación — Backend
\`\`\`bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configura tu conexión a Postgres en .env
php artisan migrate
php artisan db:seed
php artisan serve
\`\`\`

## Instalación — Frontend
\`\`\`bash
cd frontend
npm install
cp .env.example .env
npm run dev
\`\`\`

## Usuarios de prueba (seed)
| Rol | Correo | Contraseña | MFA |
|---|---|---|---|
| ADMIN | admin@test.com | Admin123@45 | No |
| USER | user1@test.com | User123@45 | No |
| USER | user2@test.com | User223@45 | Sí (secreto: JBSWY3DPEHPK3PXP) |

## Controles de seguridad implementados
(lista aquí cada RS-01 a RS-10 con una línea de descripción — usa las
explicaciones de este mismo documento, sección "PASO 1")