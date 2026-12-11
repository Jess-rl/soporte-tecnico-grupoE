# Sistema de Gestión de Mantenimiento de Equipos y Soporte Técnico

Proyecto universitario del **Grupo E** para el desarrollo de un sistema web de gestión de mantenimiento de equipos y soporte técnico con PHP y MySQL (PDO). Este repositorio reúne el avance acumulado hasta la **Parte 4**:

- **Parte 1:** Definición de alcance, requerimientos, diseño detallado del software y primera bitácora.
- **Parte 2:** Estructura del proyecto `soporte_tecnico/`, script de base de datos, conexión PDO, módulo inicial de clientes y documentación de la etapa.
- **Parte 3:** Flujo completo de equipos, tickets y seguimiento de diagnósticos/estados, menú compartido, utilidades y mejoras de interfaz/validación.
- **Parte 4:** Tolerancia a fallos, manejo centralizado de errores, transacciones seguras con `rollBack()`, refuerzo de validaciones, plan de pruebas y documentación final de entrega.

## Avances por entrega

### Parte 1: Definición y diseño inicial
- **Alcance y requerimientos:** Definición de límites del sistema y levantamiento de requisitos funcionales y no funcionales (`Documento_Alcance.docx` y `Documento_Requerimientos.docx`).
- **Diseño detallado:** Arquitectura y lineamientos iniciales del software (`Diseño_Detallado_Software.docx`).
- **Seguimiento:** Primera bitácora de trabajo y coordinación del Grupo E (`BIT_01_GRUPO-E_06122026.docx`).

### Parte 2: Base de datos, conexión y primer avance de código
- **Estructura del proyecto:** Organización de carpetas en `soporte_tecnico/` (`assets/`, `bd/`, `config/`, `logica/`, `vistas/` e `index.html`).
- **Base de datos y conexión:** Creación del script SQL (`bd/bd_soporte_tecnico.sql`) y configuración de conexión mediante PDO (`config/conexion.php`).
- **Módulo inicial de clientes:** Vista de registro y consulta (`vistas/clientes/registrar_clientes.php`), funciones CRUD (`logica/clientes_crud.php`), hojas de estilo (`assets/css/styles.css`) y validaciones en el cliente (`assets/js/validaciones.js`).
- **Documentación de la etapa:** Avance del artículo (`Avance_Articulo_Parte2.docx`), guía de entorno (`Instrucciones del IDE.docx`) y segunda bitácora (`BIT_02_GRUPO-E_07122026.docx`).

### Parte 3: Continuación del flujo (cliente → equipo → ticket → seguimiento)
- **Módulo de equipos:** Registro de equipos vinculados a un cliente, filtrado por cliente y enlace directo para abrir ticket (`logica/equipos_crud.php`, `vistas/equipos/registrar_equipos.php`).
- **Módulo de tickets:** Apertura de tickets asociados a un equipo, listado con filtro por estado y regla de un solo ticket abierto por equipo a la vez (`logica/tickets_crud.php`, `vistas/tickets/registrar_tickets.php`).
- **Seguimiento y cambio de estado:** Vista de detalle con datos del cliente y del equipo, registro de diagnósticos y avances en `Diagnosticos`, cambio de estado hasta *Entregado* (registra fecha de cierre y bloquea nuevas modificaciones) e historial cronológico (`vistas/tickets/seguimiento_ticket.php`).
- **Código compartido:** Menú común de navegación con detección de vista activa (`vistas/compartido/menu.php`) y constantes de estados más funciones auxiliares como `e()` y `claseEstado()` (`logica/utilidades.php`).
- **Ajustes sobre la base previa:** Validaciones separadas por formulario en `validaciones.js`, enlace *Ver equipos* desde la tabla de clientes, estilos visuales para estados y `SET NAMES utf8mb4` en el SQL para conservar tildes en los estados.

### Parte 4: Tolerancia a fallos y plan de pruebas
- **Manejo centralizado de errores:** Incorporación de `config/errores.php` con `registrarError()` (registro en log del servidor), `mostrarErrorAmigable()` (mensajes claros sin exponer detalles técnicos) y `set_exception_handler()` para excepciones no capturadas.
- **Conexión y transacciones seguras:** `config/conexion.php` integra `errores.php` con aviso controlado ante fallos de conexión; en `tickets_crud.php` las operaciones de apertura y actualización usan transacciones con `rollBack()` ante cualquier error.
- **Validaciones y control de duplicados:** Límites de longitud en nombre y correo de clientes (120 caracteres), observaciones y campos de diagnóstico/trabajo, además de control de colisiones `23000` (`UNIQUE`) al registrar.
- **Documentación de la etapa:** Plan de pruebas (`Plan_Pruebas.docx`), actualización del diseño detallado, guía del IDE y artículo, y cuarta bitácora (`BIT_04_GRUPO-E_09122026.docx`).

## Estructura del código (`soporte_tecnico/`)

```text
soporte_tecnico/
├── assets/
│   ├── css/
│   │   └── styles.css
│   └── js/
│       └── validaciones.js
├── bd/
│   └── bd_soporte_tecnico.sql
├── config/
│   ├── conexion.php
│   └── errores.php               (Parte 4)
├── logica/
│   ├── clientes_crud.php
│   ├── equipos_crud.php          (Parte 3)
│   ├── tickets_crud.php          (Parte 3)
│   └── utilidades.php            (Parte 3)
├── vistas/
│   ├── clientes/
│   │   └── registrar_clientes.php
│   ├── compartido/
│   │   └── menu.php              (Parte 3)
│   ├── equipos/
│   │   └── registrar_equipos.php       (Parte 3)
│   └── tickets/
│       ├── registrar_tickets.php       (Parte 3)
│       └── seguimiento_ticket.php      (Parte 3)
├── index.html
└── README.md