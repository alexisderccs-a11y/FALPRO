# Ahora_proyect - Planificación Académica (entrega completa)

Resumen:
- Autenticación: nativa PostgreSQL (usuario = cédula, contraseña DB). Validación por rol 'planificacion_academica'.
- Conexión: PDO dinámica con credenciales del usuario (guardadas en sesión).
- Esquema: planificacion_academica + planificacion_horario (horarios separados).
- unidad_curricular.duc: 1 => Semestral, 2 => Anualizada.
- Seguridad: CSRF, transacciones, manejo de errores (privilegios), sesiones endurecidas.

Quick start (Docker, recomendado):
1. Coloca `backup_inscripcion_2025_0219.sql` en la raíz del repo (si lo tienes).
2. Levanta:
   docker compose down -v
   docker compose up --build -d
3. Abre http://localhost:8000
4. Pide a Katy (DBA) crear usuarios Postgres, agregar al rol planificacion_academica y otorgar GRANTs necesarios (SELECT/INSERT/UPDATE en las tablas pertinentes).

Estructura:
- docker/
  - php/Dockerfile
- procesamiento/
  - db_pdo.php
  - csrf.php
  - auth_check.php
  - schema_helper.php
  - planificacion_service.php
  - approval_actions.php
- vista/
  - componentes/header.php
  - estilos/styles_inicio.css
  - inicio_pa.php
  - crear_planificacion.php
  - gestion_planificacion.php
  - editar_planificacion.php
- approval_module.php
- login.php, login_action.php, index.php
- scripts/diagnostics.sql

Notas:
- El fichero de respaldo (backup_inscripcion_2025_0219.sql) puede ser grande; si no lo incluyes en el ZIP, colócalo manualmente en la raíz antes de levantar Docker.
- Recomendado: usar HTTPS en producción y cifrar la contraseña en sesión si es posible.