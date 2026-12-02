# Respaldos y restauración

## 1. Objetivo

Recuperar SIGIMO frente a pérdida de base, evidencias, configuración o release.

## 2. Elementos a proteger

| Elemento | Estrategia |
|---|---|
| Base MySQL | Dump lógico consistente |
| Evidencias locales | Archivo comprimido |
| Evidencias FTPS | Respaldo del proveedor/servidor FTP |
| `.env` | Copia cifrada y controlada |
| Código | Git y paquetes de release |
| Certificados | Certbot/proveedor; no guardar llaves en Git |
| Logs | Retención según política |

## 3. Política sugerida

- Respaldo diario.
- Retención diaria mínima de 30 días.
- Copia fuera del servidor de aplicación.
- Cifrado en reposo y tránsito.
- Prueba de restauración mensual.
- Acceso limitado.
- Alerta si no se genera el respaldo.

Adapta la retención a las obligaciones institucionales.

## 4. Cuenta MySQL de respaldo

Utiliza una cuenta independiente con los privilegios mínimos necesarios para `mysqldump`.

Plantilla:

```text
ops/backup/mysql-client.cnf.example
```

Instala como:

```bash
sudo install -m 0600 -o root -g root \
  ops/backup/mysql-client.cnf.example \
  /etc/sigimo/mysql-backup.cnf
```

Nunca pases la contraseña mediante `--password=...`.

## 5. Configuración

```bash
sudo install -m 0600 -o root -g root \
  ops/backup/backup.env.example \
  /etc/sigimo/backup.env
sudo editor /etc/sigimo/backup.env
```

## 6. Crear respaldo

```bash
sudo ops/backup/backup.sh /etc/sigimo/backup.env
```

Salida:

```text
/srv/backups/sigimo/20261127T180000Z/
├── database.sql.gz
├── evidences-local.tar.gz    opcional
├── VERSION
├── composer.lock
├── manifest.txt
└── SHA256SUMS
```

El archivo `.env` no se incluye salvo que `INCLUDE_ENV=true`. Cuando se incluya, el directorio de respaldo debe estar cifrado y restringido.

## 7. XAMPP/Windows

Scripts disponibles:

```text
ops/backup/backup.ps1
ops/backup/restore.ps1
```

Ejemplo:

```powershell
PowerShell -ExecutionPolicy Bypass -File ops\backup\backup.ps1 -IncludeLocalEvidence
```

La tarea puede programarse con el Programador de tareas de Windows usando una cuenta restringida. Las credenciales MySQL se leen desde un archivo `mysql-backup.cnf` fuera del proyecto.

## 8. Programar en Linux

```bash
sudo cp ops/systemd/sigimo-backup.service /etc/systemd/system/
sudo cp ops/systemd/sigimo-backup.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now sigimo-backup.timer
sudo systemctl list-timers sigimo-backup.timer
```

Prueba:

```bash
sudo systemctl start sigimo-backup.service
sudo journalctl -u sigimo-backup.service
```

## 9. Verificar

```bash
cd /srv/backups/sigimo/FECHA
sha256sum -c SHA256SUMS
gzip -t database.sql.gz
tar -tzf evidences-local.tar.gz
```

También debes comprobar que el dump contiene las tablas esperadas.

## 10. Restauración de prueba

Utiliza una base aislada:

```bash
mysql -u root -p -e "CREATE DATABASE sigimo_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gzip -dc database.sql.gz | mysql -u restore_user -p sigimo_restore_test
```

Ejecuta consultas de control y, cuando sea posible, una copia de la aplicación contra esa base.

## 11. Restauración real

Precondiciones:

- autorización;
- identificación del incidente;
- respaldo seleccionado;
- checksum válido;
- ventana de mantenimiento;
- copia del estado actual cuando sea posible.

Comando:

```bash
sudo ops/backup/restore.sh \
  /srv/backups/sigimo/FECHA \
  /etc/sigimo/backup.env \
  --confirm=RESTORE_SIGIMO
```

Después de una restauración correcta:

```bash
php bin/check-production.php --db --storage
php bin/post-deploy-check.php
```

Si MySQL o la extracción de evidencias fallan, el script deja el modo mantenimiento activo. No lo desactives hasta revisar la consistencia, decidir si se repite la restauración o recuperar otro punto y documentar el incidente.

## 12. Evidencias FTPS

El script local no descarga toda la raíz FTPS. Configura en el servidor remoto:

- snapshot;
- replicación;
- backup del volumen;
- retención;
- prueba de recuperación.

La base y el almacenamiento remoto deben corresponder al mismo punto temporal cuando se realiza recuperación ante desastre.

## 13. Recuperación por escenario

### Base dañada, archivos íntegros

Restaurar `database.sql.gz`; no sobrescribir evidencias.

### Evidencias locales dañadas, base íntegra

Restaurar `evidences-local.tar.gz`; después comprobar SHA-256 desde SIGIMO.

### Release defectuosa

Usar rollback de release; no restaurar base salvo que exista una incompatibilidad de esquema confirmada.

### `.env` perdido

Recuperar desde copia cifrada o volver a configurar. Conservar `APP_KEY` original para que tokens y cookies firmadas vigentes sigan siendo verificables.

## 14. Registro de restauración

Documentar:

- fecha y hora;
- responsable;
- motivo;
- respaldo utilizado;
- checksum;
- duración;
- datos perdidos estimados;
- pruebas ejecutadas;
- resultado;
- acciones correctivas.
