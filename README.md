# 🚀 OtGest - Sistema de Gestión de Órdenes de Trabajo

<p align="center">
  <img src="public/assets/images/logos/light-logo.svg" alt="OtGest Logo" width="280">
  <br>
  <b>Plataforma autohospedada de gestión, control, facturación y seguimiento de órdenes de trabajo (OT) y partes de seguridad en postes, basada en PHP (CodeIgniter 4) y SQLite3.</b>
  <br><br>
  <a href="https://github.com/fredeabal/otgest-teleco/releases"><img src="https://img.shields.io/badge/version-2.0-orange.svg" alt="Version 2.0"></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg" alt="PHP 8.2+"></a>
  <a href="https://codeigniter.com/"><img src="https://img.shields.io/badge/CodeIgniter-4.x-DD4814.svg" alt="CodeIgniter 4"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-blue.svg" alt="License MIT"></a>
</p>

---

## 🚀 Instalación en 1 Paso

En cualquier servidor **Debian 11/12** o **Ubuntu 20.04 / 22.04 / 24.04** limpio con acceso root (VPS o máquina virtual), ejecuta el siguiente comando en tu terminal:

```bash
bash <(curl -s https://raw.githubusercontent.com/fredeabal/otgest-teleco/main/install.sh)
```

El script se encargará automáticamente de todo el proceso de instalación y configuración del servidor web Nginx, dependencias del sistema, PHP, base de datos SQLite y permisos del proyecto.

### 🔑 Credenciales por Defecto tras la Instalación
* **URL:** `http://TU_IP_O_DOMINIO`
* **Email:** `admin@demo.com`
* **Password:** `admin1234`

### ⚙️ Configuración Post-Instalación Recomendada

Para el correcto funcionamiento de todas las características de OtGest, se recomienda configurar:

#### 1. 📧 Configuración de Correo (SMTP)
OtGest utiliza el servicio de correo para enviar copias detalladas de las órdenes de trabajo (con sus adjuntos y PDFs de partes de postes), resúmenes de facturación mensual y recuperación de contraseñas de usuarios.
1. Ve a **Ajustes SMTP** en la barra lateral del panel de administración.
2. Introduce los datos de tu servidor de correo (Host, Puerto, Usuario, Contraseña y tipo de encriptación TLS/SSL).
3. Utiliza la opción **Enviar Correo de Prueba** para verificar que la configuración sea correcta.

#### 🔧 Archivo de Configuración Global (.env)
El archivo `.env` se encuentra en la raíz de la instalación y almacena las variables principales del sistema (como la URL base del sitio `app.baseURL`, la ubicación de la base de datos SQLite y el entorno de ejecución). Puedes editarlo en cualquier momento desde la terminal mediante el comando:

```bash
nano /var/www/otgest/.env
```

---

## 🔄 Actualizar a la última versión

Para actualizar un servidor OtGest existente a la última versión disponible (sin perder tus datos registrados, configuraciones o base de datos), simplemente ejecuta:

```bash
bash <(curl -s https://raw.githubusercontent.com/fredeabal/otgest-teleco/main/update.sh)
```

---

## ✨ Características Principales

* 📊 **Dashboard de Métricas y Exportación CSV:** Panel visual con contador de órdenes agrupadas por tipo (Instalación, Avería, Modificación, Traslado, Portabilidad, Baja, Auditoría), gráfico histórico interactivo con ApexCharts y exportación filtrada a CSV protegida frente a inyección de fórmulas.
* ⚡ **Validación de Duplicados en Tiempo Real:** Al ingresar o editar un "Número de Orden", una consulta AJAX verifica al instante si ya existe; si es así, resalta el campo y enlaza directamente a la orden existente.
* 🔄 **Navegación de Órdenes Dinámica:** Botones de Anterior y Siguiente en la ficha de cada orden respetando los permisos (cada técnico navega solo por sus OTs; los administradores con acceso global navegan por toda la base de datos).
* 🧗 **Partes de Seguridad en Postes:** Integrados directamente en cada orden de trabajo, con checklist de seguridad, datos del técnico (incluyendo DNI), editor interactivo de mapa de acometida con cálculo de distancia por recorrido, generación de PDF individual o consolidado por OT y adjunto automático al enviar la OT por correo.
* 💶 **Facturación Mensual:** Resumen mensual de órdenes imputables con filtros por mes, año y técnico, desglose de importes, generación de informe en PDF y envío directo por correo electrónico.
* 📁 **Gestión de Archivos, Plantillas y Tareas (To-Do):** Subida de fotos y evidencias por OT con limpieza física en servidor (`unlink`) al eliminar registros, plantillas reutilizables de texto por técnico y lista de tareas pendientes.
* 📧 **Envío de Ficha por Correo:** Envío de la ficha completa de la orden de trabajo por SMTP incluyendo fotos adjuntas y los partes de postes en PDF.
* 🛠️ **Mantenimiento y Backups Completos:** Desfragmentación y optimización de SQLite (`VACUUM`), índices de rendimiento, limpieza de sesiones/logs/debugbar y descarga/restauración de **copias completas en `.zip` (BD SQLite + `public/uploads/`)** o solo base de datos (`.db`/`.sqlite`) con validación de seguridad y rollback automático.
* 🛡️ **Seguridad Basada en Roles (RBAC):** Control de acceso mediante CodeIgniter Shield, protección CSRF, cabeceras de seguridad, validación de rutas y permisos por módulo.

---

## 🧪 Tests Automatizados

El proyecto cuenta con una suite de tests unitarios (`tests/unit/`) y de integración/E2E (`tests/feature/`) con PHPUnit que cubre lógica de dominio (órdenes, analítica, facturación mensual, partes de postes, SMTP, gestión de usuarios y backups completos) y flujos completos HTTP con aislamiento de permisos.

Para ejecutar toda la suite de tests:

```bash
vendor/bin/phpunit --no-coverage
```

Para ejecutar un archivo de test concreto:

```bash
vendor/bin/phpunit --no-coverage tests/unit/SystemBackupTest.php
```

---

## 🛠️ Stack Tecnológico

| Componente | Tecnología |
| :--- | :--- |
| **Backend Core** | CodeIgniter 4.x (PHP 8.2+) |
| **Autenticación y RBAC** | CodeIgniter Shield |
| **Base de Datos** | SQLite3 (con índices de rendimiento y backups `VACUUM INTO`) |
| **Generación de PDF** | Dompdf 3.x |
| **Frontend** | Bootstrap 5 (Estética Dark Premium), SweetAlert2, ApexCharts, Flatpickr, Tabler Icons |
| **Testing** | PHPUnit 10.5 (Tests Unitarios y Feature/E2E) |

---

## 🔒 Exención de Responsabilidad

- **Privacidad Local:** OtGest no recopila ni transmite información a servidores externos. Toda la configuración, contraseñas y base de datos se almacenan localmente en tu propio servidor.
- **Responsabilidad:** El usuario es el único responsable de la seguridad de su infraestructura y de realizar copias de seguridad de sus archivos de datos de forma regular.
- **Licencia:** Distribuido "tal cual" (As Is) bajo la licencia MIT.
